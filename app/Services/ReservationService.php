<?php

namespace App\Services;

use App\Models\TicketMachine;
use App\Models\Coupon;
use App\Models\CouponFairwayType;
use App\Models\Fairway;
use App\Models\FairwayType;
use App\Models\Member;
use App\Models\MemberTopup;
use App\Models\MemberTopupLog;
use App\Models\MemberTopupPlanFairwayType;
use App\Models\Payment;
use App\Models\PaymentItem;
use App\Models\Reservation;
use App\Models\ReservationItem;
use App\Models\ReservationPaymentLog;
use App\Models\Store;
use App\Models\User;
use App\Services\ECPay\Payment\Ecpg\RefundService as CreditCardRefundService;
use App\Services\QRLock\ContractPasswordCreator;
use App\Services\QRLock\ContractPasswordDeleter;
use App\Services\QRLock\ContractPasswordQRCodeGenerator;
use DateInterval;
use DateTime;

use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use App\Exceptions\ReservationException;
// use App\Jobs\SetQRLockDataJob;


class ReservationService
{
	protected $topupService;
	protected $paymentService;
	protected $cardRefundService;

	const REQUEST_SOURCE_BACKEND = 'backend';
	const REQUEST_SOURCE_FRONTEND = 'frontend';

	function __construct(MemberTopupService $memberToupService, PaymentService $paymentService)
	{
		$this->topupService = $memberToupService;
		$this->paymentService = $paymentService;
		$this->cardRefundService = new CreditCardRefundService();
	}

	/**
	 * 取得前台預約單網址
	 *
	 * @param Reservation $reservation
	 * @param boolean $toFullPath
	 * @return string
	 */
	public static function getFrontPageUrlPath(Reservation $reservation, $toFullPath = true)
	{
		$defaultRoutePath = env('FRONT_RESERVATION_URL_PATH');
		$subPath = !empty($defaultRoutePath) ? $defaultRoutePath . '/' . $reservation->urlcode : 'result/' . $reservation->urlcode;
		if ($toFullPath) {
			return config('app.url') . '/#' . '/' . $subPath;
		}
		return $subPath;
	}

	function reserve($orderInfo, $items, $payment, $requestSource = Reservation::SOURCE_FRONTEND)
	{
		$orderInfo[Reservation::FIELD_SOURCE] = $requestSource;
		$maxRetries = 3;
		$retry = 0;

		// 🔒 只在預約時設定短鎖等待時間
		DB::statement('SET SESSION innodb_lock_wait_timeout = 3');

		while ($retry < $maxRetries) {
			try {
				$reservation = DB::transaction(function () use ($orderInfo, $items, $payment, $requestSource) {

					list($orderInfo, $items, $payment, $topup) = $this->prepareReservationData($orderInfo, $items, $payment, $requestSource, false);
					$topupamount = $orderInfo[Reservation::PAIDTOPUP];
					$accountsreceivable = $orderInfo[Reservation::TOTALAMOUNT];


					if ($accountsreceivable > 0 && (!isset($orderInfo[Reservation::RECEIPTISSUETYPE]) || empty($orderInfo[Reservation::RECEIPTISSUETYPE]))) {
						throw new Exception("請選擇發票開立方式");
					}

					$orderInfo['createduser_id'] = Auth::id();
					$orderInfo['modifieduser_id'] = $orderInfo['createduser_id'];
					$orderInfo['store_id'] = Store::DEFAULT_STORE_ID;

					$reservation = Reservation::create($orderInfo);
					if ($reservation) {
						$reservation->serialno = $this->getNewSerialno($reservation);
						$createdTime = new DateTime($reservation->created_at);
						$reservation->urlcode = $this->getRandomCode(5) . $createdTime->getTimestamp();
						$reservation->update();

						if ($topupamount > 0) {
							// 減少會員點數、新增會員點數紀錄，減少會員儲值方案剩餘點數
							$this->topupService->deduct($topup, $topupamount, "預約單扣儲值", $reservation->id);
						}
					}

					$this->_updateItems($reservation, $items);

					$payment[Payment::FIELD_AMOUNT] = $accountsreceivable;
					if ($accountsreceivable > 0) {
						$this->addPayment($reservation, $payment);
					}

					$reservation = $this->setTransactionToken($reservation);
					$reservation->items;
					$reservation = $reservation->fresh();

					return $reservation;
				});

				// ✅ 預約成功後，非同步處理 QRLock
				if ($reservation && $reservation->totalamount == 0) {
					// $reservation->update(['qrlock_process_status' => 'pending']);
					// dispatch(new SetQRLockDataJob($reservation->id))->delay(now()->addSeconds(5));
					// 付款後，立即產生QRLockData
					try {
						$this->setQRLockData($reservation);
					} catch (\Throwable $th) {
						Log::error($th->getMessage(), $th->getTrace());
					}
				}

				return $reservation;
			} catch (\Exception $e) {
				if ($this->isDeadlockOrTimeoutException($e) && $retry < $maxRetries - 1) {
					$retry++;
					$delay = 200 * $retry;
					usleep($delay * 1000);

					Log::warning("Reservation retry #{$retry}", [
						'user_id' => Auth::id(),
						'error' => $e->getMessage(),
						'fairway_ids' => array_column($items, ReservationItem::FIELD_FAIRWAY_ID)
					]);
					continue;
				}

				// 🎯 拋出數字錯誤碼的自定義異常
				if ($this->isDeadlockOrTimeoutException($e)) {
					throw ReservationException::systemBusy();
				}

				if (strpos($e->getMessage(), '已被預約') !== false) {
					throw ReservationException::fairwayOccupied($e->getMessage());
				}

				if ($e instanceof ValidationException) {
					throw ReservationException::validationFailed($e->getMessage());
				}

				throw ReservationException::generalError($e->getMessage());
			}
		}

		throw ReservationException::systemBusy();
	}

	/**
	 * 檢查是否為死鎖或鎖等待逾時異常
	 */
	private function isDeadlockOrTimeoutException(\Exception $e)
	{
		$message = $e->getMessage();
		$code = $e->getCode();

		return $code == 40001 ||
			strpos($message, 'Deadlock found') !== false ||
			strpos($message, 'Lock wait timeout') !== false ||
			strpos($message, 'try restarting transaction') !== false;
	}

	function update(Reservation $reservation, $orderInfo, $items, $payment, $requestSource = Reservation::SOURCE_FRONTEND)
	{
		$orderInfo[Reservation::FIELD_SOURCE] = $requestSource;
		$orderInfo[Reservation::MODIFIEDUSER_ID] = Auth::id();
		switch ($reservation->state) {
			case Reservation::STATE_NEW:
				# 可修改全部的資料
				// 若使用會員儲值或優惠付款就不可以再修改訂單，只能取消預約單
				// 不用儲值就要還原儲值、不用優惠就要還原優惠、需要更新應付款總金額這樣，整筆已付款的話，因為已經開好 QRCode 也寄信通知了，所以就取消預約單

				return $this->_updateAll($reservation, $orderInfo, $items, $payment, $requestSource);
			default:
				# 只能修改備註、訂位人
				return $this->_updateNormalData($reservation, $orderInfo);
				break;
		}
	}

	function _updateAll(Reservation $reservation, $orderInfo, $items, $paymentInfo, $requestSource = Reservation::SOURCE_FRONTEND)
	{
		$maxRetries = 3;
		$retry = 0;

		DB::statement('SET SESSION innodb_lock_wait_timeout = 3');

		while ($retry < $maxRetries) {
			try {
				list($orderInfo, $items, $paymentInfo, $topup) = $this->prepareReservationData($orderInfo, $items, $paymentInfo, $requestSource, false, $reservation);

				$reservation = DB::transaction(function () use ($reservation, $orderInfo, $items, $paymentInfo, $topup) {
					$topupamount = $orderInfo[Reservation::PAIDTOPUP];
					$accountsreceivable = $orderInfo[Reservation::TOTALAMOUNT];

					$orgTopupAmount = round($reservation->paidtopup);
					$orgTopup = $reservation->membertopup;

					$shouldDeductTopup = false;
					if ($topupamount > 0) {
						$shouldDeductTopup = true;
					}

					if ($orgTopupAmount > 0) {
						if ($orgTopupAmount != $topupamount || $orgTopup->membertopupplan_id != $topup->membertopupplan_id) {
							$shouldDeductTopup = true;
							$this->topupService->rollbackTopupByReservation($reservation, '取消儲值支付');
						} else {
							$shouldDeductTopup = false;
						}
					}

					if ($topupamount > 0 && $shouldDeductTopup) {
						$this->topupService->deduct($topup->fresh(), $topupamount, "預約單扣儲值", $reservation->id);
					}

					$this->_updateItems($reservation, $items);

					$payment = $this->paymentService->getByReservation($reservation);
					if (empty($payment)) {
						if ($accountsreceivable > 0) {
							$this->addPayment($reservation, $paymentInfo);
						}
					} else {
						if ($accountsreceivable > 0) {
							$this->updatePayment($reservation, $payment, $paymentInfo);
						} else {
							$this->paymentService->delete($payment);
						}
					}

					// source 新增資料才能設定
					unset($orderInfo[Reservation::FIELD_SOURCE]);
					$reservation->update($orderInfo);

					return $reservation->fresh();
				});

				// ✅ 預約成功後，非同步處理 QRLock
				if ($reservation && $reservation->totalamount == 0) {
					// $reservation->update(['qrlock_process_status' => 'pending']);
					// dispatch(new SetQRLockDataJob($reservation->id))->delay(now()->addSeconds(5));
					// 付款後，立即產生QRLockData
					try {
						$this->setQRLockData($reservation);
					} catch (\Throwable $th) {
						Log::error($th->getMessage(), $th->getTrace());
					}
				}

				return $reservation;
			} catch (\Exception $e) {
				if ($this->isDeadlockOrTimeoutException($e) && $retry < $maxRetries - 1) {
					$retry++;
					$delay = 200 * $retry;
					usleep($delay * 1000);

					Log::warning("Reservation update retry #{$retry}", [
						'reservation_id' => $reservation->id,
						'error' => $e->getMessage()
					]);
					continue;
				}

				// 🎯 拋出數字錯誤碼的自定義異常
				if ($this->isDeadlockOrTimeoutException($e)) {
					throw ReservationException::systemBusy("修改預約失敗，系統繁忙請稍後再試");
				}

				if (strpos($e->getMessage(), '已被預約') !== false) {
					throw ReservationException::fairwayOccupied($e->getMessage());
				}

				if ($e instanceof ValidationException) {
					throw ReservationException::validationFailed($e->getMessage());
				}

				throw ReservationException::generalError($e->getMessage());
			}
		}

		throw ReservationException::systemBusy("修改預約失敗，系統繁忙請稍後再試");
	}

	function _updateNormalData(Reservation $reservation, $orderInfo)
	{

		$reservation->processmemo = $orderInfo[Reservation::PROCESSMEMO] ?? null;
		$reservation->membername = $orderInfo[Reservation::MEMBERNAME];
		$reservation->membercellphone = $orderInfo[Reservation::MEMBERCELLPHONE];
		$reservation->memberemail = $orderInfo[Reservation::MEMBEREMAIL];
		$reservation->update();

		return $reservation;
	}


	private function _updateItems(Reservation $reservation, $items)
	{
		$itemIds = [];
		foreach ($items as $item) {
			$item[ReservationItem::FIELD_RESERVATION_ID] = $reservation->id;
			$fairwayId = $item[ReservationItem::FIELD_FAIRWAY_ID];

			if (!Fairway::find($fairwayId)) {
				throw new Exception("找不到球道 ID: " . $fairwayId);
			}

			$itemIdnet = [
				ReservationItem::FIELD_RESERVATION_ID =>  $item[ReservationItem::FIELD_RESERVATION_ID],
				ReservationItem::FIELD_FAIRWAY_ID =>  $fairwayId,
			];

			$dbItem = ReservationItem::updateOrCreate($itemIdnet, $item);
			$itemIds[] = $dbItem->id;
		}

		// 移除不需要的項目
		ReservationItem::where(ReservationItem::FIELD_RESERVATION_ID, $reservation->id)->whereNotIn('id', $itemIds)->delete();
	}

	const ACTION_FIELD_TOPUPCODE = 'topupcode';
	const ACTION_FIELD_COUPONCODE = 'couponcode';
	/**
	 * 準備預約單資料
	 *
	 * @param array $orderInfo
	 * @param array $items
	 * @param array $payment
	 * @param bool $requestSource 是否由後台新增
	 * @param int $isPreview
	 * @param Reservation $reservation
	 * @return [$orderInfo, ReservationItemList]
	 */
	function prepareReservationData($orderInfo, $items, $payment, $requestSource = Reservation::SOURCE_FRONTEND, $isPreview = false, Reservation $reservation = null)
	{

		$ignoreReservationId = null;
		if (!empty($reservation)) {
			$ignoreReservationId = $reservation->id;
		}

		if (empty($items)) {
			throw new Exception("請至少選擇一個球道");
		}

		// 球道必須為同一個球道分類
		$fairwayTypeId = null;
		foreach ($items as $item) {
			$fairway = Fairway::find($item[ReservationItem::FIELD_FAIRWAY_ID]);
			if (empty($fairway)) {
				throw new Exception("球道 (ID: {$item[ReservationItem::FIELD_FAIRWAY_ID]}) 不存在");
			}

			if (empty($fairwayTypeId)) {
				$fairwayTypeId = $fairway->fairwaytype_id;
			} else {
				if ($fairwayTypeId != $fairway->fairwaytype_id) {
					throw new Exception("球道必須屬於相同的球道分類");
				}
			}
		}

		// 秒數歸 0 ，陰晦後續的計算是否有庫存球道時間都為整分鐘
		$orderInfo[Reservation::EXPECTSTARTTIME] = self::getValidExpectTime(new DateTime($orderInfo[Reservation::EXPECTSTARTTIME]))->format('Y-m-d H:i:s');
		$orderInfo[Reservation::EXPECTENDTIME] = self::getValidExpectTime(new DateTime($orderInfo[Reservation::EXPECTENDTIME]))->format('Y-m-d H:i:s');

		// 時段防呆
		$this->validReservePeriod($orderInfo[Reservation::EXPECTSTARTTIME], $orderInfo[Reservation::EXPECTENDTIME], $requestSource);

		if ($orderInfo[Reservation::TOTALNUMBEROFPEOPLE] <= 0) {
			throw new Exception("總人數至少為 1 人");
		}

		$useCoupon = false;
		$coupon = null;
		if (isset($orderInfo[self::ACTION_FIELD_COUPONCODE]) && $orderInfo[self::ACTION_FIELD_COUPONCODE]) {
			$useCoupon = true;
			$coupon = Coupon::where(Coupon::FIELD_CODE, $orderInfo[self::ACTION_FIELD_COUPONCODE])->first();
			if (empty($coupon)) {
				throw new Exception("找不到符合優惠券");
			}
			$orderInfo[Reservation::COUPON_ID] = $coupon->id;
		}

		$useTopup = false;
		$topup = null;
		if (isset($orderInfo[self::ACTION_FIELD_TOPUPCODE]) && $orderInfo[self::ACTION_FIELD_TOPUPCODE]) {
			$topup = MemberTopup::where('code', $orderInfo[self::ACTION_FIELD_TOPUPCODE])->first();
			$useTopup = true;
			if (empty($topup)) {
				throw new Exception("找不到符合儲值代碼的會員儲值資料");
			}
		}

		$errors = [];
		$itemList = $this->getValidItems(
			$orderInfo[Reservation::EXPECTSTARTTIME],
			$orderInfo[Reservation::EXPECTENDTIME],
			$orderInfo[Reservation::TOTALNUMBEROFPEOPLE],
			$items,
			$topup,
			$isPreview,
			$ignoreReservationId
		);
		$errors['items'] = $itemList->errors;

		$totalitemamount = $itemList->totalamount;
		$items = $itemList->items;
		$orderInfo[Reservation::TOTALPERPERSONFEE] = $itemList->totalPersonFee;
		$orderInfo[Reservation::TOTALFAIRWAYFEE] = $itemList->totalFairwayFee;
		$orderInfo[Reservation::ITEMTOTALAMOUNT] = $totalitemamount;
		$accountsreceivable = $totalitemamount;


		// 應收帳款 = 總球道費 + 總人頭費
		//會員優惠折扣針對球道費用
		$totalFairwayFee = $orderInfo[Reservation::TOTALFAIRWAYFEE];
		$orderInfo[Reservation::TOPUPDISCOUNTAMOUNT] = 0;
		$topupamount = 0;
		if ($useTopup) {
			if ($totalFairwayFee > 0) {
				// 應收帳款大於0 才需要使用儲值支付
				//EX: 100 元打 8 折，則打折金額 20 = 應收帳款 * ( 1 - 0.8 )
				$planDiscount = round($topup->membertopupplan->discount, 2);
				$topupdiscountAmount = round($totalFairwayFee * (1 - $planDiscount));
				$accountsreceivable -= $topupdiscountAmount;
				$orderInfo[Reservation::MEMBER_ID] = $topup->member_id;
				$orderInfo[Reservation::FIELD_MEMBERTOPUP_ID] = $topup->id;
				$orderInfo[Reservation::TOPUPDISCOUNTAMOUNT] = $topupdiscountAmount;
				$orderInfo[Reservation::TOTALFAIRWAYFEE] = $itemList->totalFairwayFee - $topupdiscountAmount;
				$orderInfo[Reservation::ITEMTOTALAMOUNT] = $accountsreceivable;
			}
		}

		// 優惠券折扣是針對整張單
		$orderInfo[Reservation::COUPONDISCOUNTAMOUNT] = 0;
		if ($useCoupon) {

			$couponDiscountamount = round($this->calculateDiscountAmount($coupon, $itemList, $accountsreceivable));
			if ($couponDiscountamount > $accountsreceivable) {
				$couponDiscountamount = $accountsreceivable;
			}

			$accountsreceivable -= $couponDiscountamount;
			$orderInfo[Reservation::COUPONDISCOUNTAMOUNT] = $couponDiscountamount;
		}

		//會員優惠折扣針對球道費用
		$orderInfo[Reservation::PAIDTOPUP] = 0;
		$topupamount = 0;
		if ($useTopup) {
			if ($accountsreceivable > 0) {
				$topupamount = round($topup->balanceamount);
				if (!empty($reservation)) {
					// 若是修改訂單，則要加上原本已使用的儲值金額
					$topupamount = $topupamount + round($reservation->paidtopup);
				}
				if (empty($topupamount)) {
					if (!$isPreview) {
						throw new Exception("已無儲值金額可以折抵，請洽櫃台儲值");
					} else {
						$errors[self::ACTION_FIELD_TOPUPCODE] = "已無儲值金額可以折抵，請洽櫃台儲值";
					}
				}

				// 應收帳款大於0 才需要使用儲值支付
				if ($topupamount > $accountsreceivable) {
					// 儲值 > 應收帳款
					$topupamount = $accountsreceivable;
				}

				$orderInfo[Reservation::MEMBER_ID] = $topup->member_id;
				$orderInfo[Reservation::FIELD_MEMBERTOPUP_ID] = $topup->id;
				$orderInfo[Reservation::PAIDTOPUP] = $topupamount;
				$accountsreceivable -= $topupamount;
			}
		}

		// itemtotalamount: 商品總額 (全部球道費用) 
		// totalamount 總應收金額 = 商品總額 - 優惠折扣 - 儲值
		$orderInfo[Reservation::TOTALAMOUNT] = $accountsreceivable; // 應收帳款
		if ($accountsreceivable == 0) {
			$orderInfo[Reservation::STATE] = Reservation::STATE_PAID;
			$orderInfo[Reservation::SETTLEDSTATE] = Reservation::SETTLEDSTATE_SETTLED;
		}

		if (isset($payment[PAYMENT::FIELD_RECEIPTISSUETYPE])) {
			$orderInfo[Reservation::RECEIPTISSUETYPE] = $payment[PAYMENT::FIELD_RECEIPTISSUETYPE];
		}

		$payment[Payment::FIELD_AMOUNT] = $accountsreceivable;

		return [$orderInfo, $items, $payment, $topup, $errors];
	}

	function displayPrepareReservationData($orderInfo, $items, $payment, $requestSource = Reservation::SOURCE_FRONTEND, $isPreview = false, Reservation $reservation = null)
	{
		[$orderInfo, $items, $payment, $topup, $errors] = $this->prepareReservationData($orderInfo, $items, $payment, $requestSource, $isPreview, $reservation);
		$lastFairway = null;
		foreach ($items as $index => $item) {
			$fairway = Fairway::find($item[ReservationItem::FIELD_FAIRWAY_ID]);
			$items[$index]['number'] = $fairway->number;
			$lastFairway = $fairway;
		}

		$orderInfo['fairwaytype'] = null;
		$fairwayTypePhotoService = new FairwayTypePhotoService((new ImageService()));
		if (!empty($lastFairway->fairwaytype)) {
			$orderInfo['fairwaytype'] = $fairwayTypePhotoService->show($lastFairway->fairwaytype);
		}

		$orderInfo['items'] = $items;
		$orderInfo['topup'] = $topup;
		$orderInfo['errors'] = $errors;

		return   $orderInfo;
	}

	function addPayment(Reservation $reservation, $payment)
	{
		list($payment, $paymentItems) = $this->_preparePayment($reservation, $payment);
		$this->paymentService->new(Reservation::REFERTYPE, $reservation->id, $payment, $paymentItems);
	}

	function updatePayment(Reservation $reservation, Payment $payment, $paymentInfo)
	{
		list($paymentInfo, $paymentItems) = $this->_preparePayment($reservation, $paymentInfo);
		$this->paymentService->update($payment, Reservation::REFERTYPE, $reservation->id, $paymentInfo, $paymentItems);
	}

	function _preparePayment(Reservation $reservation, $payment)
	{
		if ($reservation->receiptissuetype != Payment::RECEIPT_ISSUE_TYPE_COMPANY_INVOICE) {
			// 若發票開立類型若不是公司則發票的客戶名稱應為預約人的名稱
			$payment[Payment::FIELD_RECEIPTCUSTOMERNAME] = $reservation->membername;
		}

		$payment[Payment::FIELD_REFERNO] = $reservation->serialno;
		//設定付款人資訊
		$payment[Payment::FIELD_PAYERNAME] = $reservation->membername;
		$payment[Payment::FIELD_PAYERCELLPHONE] = $reservation->membercellphone;
		$payment[Payment::FIELD_PAYEREMAIL] = $reservation->memberemail;

		$amount = $payment[Payment::FIELD_AMOUNT];
		// 已折扣金額
		// $payment[Payment::FIELD_DISCOUNTAMOUNT] = $reservation->coupondiscountamount;
		// 使用的儲值金額
		// $payment[Payment::FIELD_PAIDTOPUP] = $reservation->topupdiscountamount;
		$paymentItems[] = [
			PaymentItem::FIELD_NAME => "球道使用費",
			PaymentItem::FIELD_QUANTITY => 1,
			PaymentItem::FIELD_PRICE => $amount,
			PaymentItem::FIELD_SUBTOTAL => $amount
		];

		return [$payment, $paymentItems];
	}

	function cancel(Reservation $reservation, $cancelreason, $shouldrefund = false)
	{
		if ($reservation->state == Reservation::STATE_CANCELED) {
			return $reservation;
		}

		// ※取消訂單有兩種，取消不退款，取消退款，取消退款會連動綠界退刷
		// ※訂單取消，後台要可以去操作 1.取消退款或是2.取消不退款，不管哪個時間點，尚未開始、進行中、已結束，都可以去取消訂單
		// ※取消不退款>>不作廢發票，取消退款>>連動發票系統作廢發票

		// 取消預約單
		// 退款含作廢發票
		// 移除預約單的密碼
		$callback = function () use ($reservation, $cancelreason, $shouldrefund) {

			// 還原儲值
			if (round($reservation->paidtopup) > 0) {
				$this->topupService->rollbackTopupByReservation($reservation, '取消預約單');
			}

			if ($shouldrefund) {
				// 退款
				$this->refund($reservation, $cancelreason);
			}

			$ticketMachines = TicketMachine::all();

			foreach ($reservation->items as $item) {
				if (!empty($item->qrlockbook)) {
					// 移除預約單的球盒機 QRLock 密碼
					foreach ($ticketMachines as $machine) {
						try {
							$qrLockPwdDeletor = new ContractPasswordDeleter($machine->qrlock_qrid, $item->qrlockbook);
							$qrLockPwdDeletor->exec();
						} catch (\Throwable $th) {
							// 因為可能有新增的 ticket machine ，但是之前的預約單沒有設定就會出現刪除失敗的問題
							// 所以就先不跳錯誤訊息
							Log::error($th->getMessage(), $th->getTrace());
						}
					}
				}
			}

			// 更新預約單狀態
			$reservation->state = Reservation::STATE_CANCELED;
			$reservation->cancelreason = $cancelreason;
			$reservation->canceltime = date('Y-m-d H:i:s');
			if (auth()->user()) {
				$reservation->canceleduser_id = auth()->user()->id;
			}
			$reservation->update();
			return $reservation->fresh();
		};
		return DB::transaction($callback);
	}

	/**
	 * 取得合理的預計時間 (秒數不列入計算)
	 * @param DateTime $datetime
	 * @return DateTime
	 */
	public static function getValidExpectTime(DateTime $datetime)
	{

		// 檢查是否為當天的最後一秒
		if ($datetime->format('H:i:s') === '23:59:59') {
			$datetime->modify('+1 second'); // 加一秒，會自動進入隔天的 00:00:00
		}
		$format = "Y-m-d H:i:00";
		$endTimeStr = $datetime->format($format);


		return DateTime::createFromFormat($format, $endTimeStr);
	}

	public static function validReservePeriod($starttime, $endtime, $requestSource = Reservation::SOURCE_FRONTEND)
	{

		// 預約時間範例:
		// 開始: 2025-01-10 10:15:00
		// 結束: 2025-01-10 11:15:00

		$error = [];
		// 驗證 1: 結束時段必須大於開始時段
		$startTimestamp = strtotime($starttime);
		$endTimestamp = strtotime($endtime);
		if ($startTimestamp > $endTimestamp) {
			$error[] = "結束時段 $endtime 必須大於開始時段 $starttime";
		}

		// 驗證 2: 時段必須大於目前時間
		$now = new DateTime();
		$nowTimestap = $now->getTimestamp();
		if ($startTimestamp < $nowTimestap) {
			throw new Exception("開始時段 $starttime 必須大於現在時間");
		}
		if ($endTimestamp < $nowTimestap) {
			throw new Exception("結束時段 $endtime 必須大於現在時間");
		}

		// 驗證 3: 時段應為15分鐘的倍數
		$startMinute = (int)date('i',  $startTimestamp);
		$endMinute = (int)date('i',  $endTimestamp);
		$fieldStart = Reservation::EXPECTSTARTTIME;
		$fieldEnd = Reservation::EXPECTENDTIME;
		if (!in_array($startMinute, [0, 15, 30, 45])) {
			$error[] = [$fieldStart => "開始時段 $starttime 必須是 15 分鐘的倍數。"];
		}
		if (!in_array($endMinute, [0, 15, 30, 45])) {
			$error[] = [$fieldEnd => "結束時段 $endtime 必須是 15 分鐘的倍數。"];
		}

		$store = Store::find(Store::DEFAULT_STORE_ID);
		$rentminhours = $store->rentminhours ?? 1; // 最短時租
		$rentmaxhours = $store->rentmaxhours ?? 24; // 最長時租
		$rentintervalhours = $store->rentintervalhours ?? 0.25; // 購買單位時數

		// 驗證 4: 確保最短最長時租限制在此時段內 ( EX: 以最短30分鐘，最長24小時為例)
		$diffInMinutes = ($endTimestamp - $startTimestamp) / 60;

		$rentMinMinutes = $rentminhours * 60;
		$rentMaxMinutes = $rentmaxhours * 60;
		if ($diffInMinutes < $rentMinMinutes || $diffInMinutes > $rentMaxMinutes) {
			$diffInMinutesToShow = self::formatMinutes($diffInMinutes);
			$rentMinMinutesToShow = self::formatMinutes($rentMinMinutes);
			$rentMaxMinutesToShow = self::formatMinutes($rentMaxMinutes);
			$error[] = [$fieldEnd => "預約時長 {$diffInMinutesToShow}須介於 {$rentMinMinutesToShow}到 {$rentMaxMinutesToShow}之間。"];
		}


		$rentIntervalMinutes = $rentintervalhours * 60;
		if ($diffInMinutes % $rentIntervalMinutes !== 0) {
			$diffInMinutesToShow = self::formatMinutes($diffInMinutes);
			$rentIntervalMinutesToShow = self::formatMinutes($rentIntervalMinutes);
			$error[] = [$fieldEnd => "預約時長 {$diffInMinutesToShow}必須是 {$rentIntervalMinutesToShow}的倍數。"];
		 }

		// 判斷當日是平日還是假日
		$dayOfWeek = date('w', $startTimestamp); // 0=星期日, 6=星期六
		$isHoliday = ($dayOfWeek == 0 || $dayOfWeek == 6);

		// 設定平日與假日的時段
		$weekdaystarttime = $store->weekdaystarttime;
		$weekdayendtime = $store->weekdayendtime;
		$holidaystarttime = $store->holidaystarttime;
		$holidayendtime = $store->holidayendtime;

		$weekdayStartObj = new DateTime(date('Y-m-d', $startTimestamp) . ' ' . $weekdaystarttime);
		$weekdayEndObj = new DateTime(date('Y-m-d', $startTimestamp) . ' ' . $weekdayendtime);
		$holidayStartObj = new DateTime(date('Y-m-d', $startTimestamp) . ' ' . $holidaystarttime);
		$holidayEndObj = new DateTime(date('Y-m-d', $startTimestamp) . ' ' . $holidayendtime);

		$weekdayEndObj = self::_calculateEndTime($weekdayStartObj, $weekdayEndObj);
		$holidayEndObj = self::_calculateEndTime($holidayStartObj, $holidayEndObj);

		$weekdayStart = $weekdayStartObj->getTimestamp();
		$weekdayEnd =  $weekdayEndObj->getTimestamp();
		$holidayStart = $holidayStartObj->getTimestamp();
		$holidayEnd = $holidayEndObj->getTimestamp();

		if ($requestSource !== Reservation::SOURCE_BACKEND) {
			// 非後台新增的需要驗證時段
			if ($isHoliday) {
				if ($startTimestamp < $holidayStart || $endTimestamp > $holidayEnd) {
					$error[] = [$fieldEnd => "假日預約時段必須介於 " . date('H:i', $holidayStart) . " 到 " . substr($weekdayendtime, 0, -3) . " 之間。"];
				}
			} else {
				if ($startTimestamp < $weekdayStart || $endTimestamp > $weekdayEnd) {
					$error[] = [$fieldEnd => "平日預約時段必須介於 " . date('H:i', $weekdayStart) . " 到 " . substr($holidayendtime, 0, -3) . " 之間。"];
				}
			}
		}

		if (!empty($error)) {
			throw ValidationException::withMessages($error);
		}

		return true;
	}

	private static function _calculateEndTime($startTime, $endTime)
	{

		// 如果結束時間小於開始時間，則表示跨天
		if ($endTime < $startTime) {
			$endTime->modify('+1 day'); // 將結束時間加一天
		}
		return $endTime;
	}


	/**
	 * 取得驗證後的預約單明細
	 *
	 * @param string $expectstarttime
	 * @param string $expectendtime
	 * @param integer $totalNumberOfPeople
	 * @param array $items
	 * @param MemberTopup $topup
	 * @param bool $isPreview
	 * @param int $ignoreReservationId 需要忽略的預約單 ID
	 * @param string $modifyBy
	 * @return ReservationItemList
	 */
	public static function getValidItems($expectstarttime, $expectendtime, $totalNumberOfPeople, $items, MemberTopup $topup = null, $isPreview = false, $ignoreReservationId = null, $modifyBy = null)
	{
		$store = Store::find(Store::DEFAULT_STORE_ID);

		// 取得閒置球道
		$eStarttimeObj = new DateTime($expectstarttime);
		$eEndtimeObj = new DateTime($expectendtime);

		if ($eEndtimeObj < (new DateTime())) {
			throw new Exception("結束時段必須大於現在");
		}

		$fairwayIds = [];
		foreach ($items as $row) {
			$fairwayIds[] = $row[ReservationItem::FIELD_FAIRWAY_ID];
		}
		$errors = [];
		if ($topup instanceof MemberTopup) {
			// 有傳入 topup 表示要用此儲值支付，所以預約單的球道分類必須與儲值的球道分類一致
			$topupFairwayTypeIds = MemberTopupPlanFairwayType::where(MemberTopupPlanFairwayType::FIELD_PLAN_ID, $topup->membertopupplan_id)
				->pluck(MemberTopupPlanFairwayType::FIELD_FAIRWAYTYPE_ID)->toArray();

			$fairwaysWithId = Fairway::whereIn('id', $fairwayIds)->get()->keyBy('id');
			$fTypeNames = FairwayTypeService::getNames($topupFairwayTypeIds);
			foreach ($fairwaysWithId as $id => $fairway) {
				if (!in_array($fairway->fairwaytype_id, $topupFairwayTypeIds)) {
					$errors[] = "請更換球道（" . FairwayType::find($fairway->fairwaytype_id)->name . " 編號：" . $fairway->number  . "） ，儲值僅可用在：" . $fTypeNames;
				}
			}

			if (!empty($errors) && !$isPreview) {
				throw ValidationException::withMessages($errors);
			}
		}

		$fairwayService = new FairwayService();
		$condition = new FairwayInvSearchCondition();
		$condition->starttime = $expectstarttime;
		$condition->endtime = $expectendtime;
		$condition->fairwayIds = $fairwayIds;
		$condition->ignoreReservationId = $ignoreReservationId;

		// 🔒 直接使用 FairwayService 的樂觀鎖檢查
		// validateByReserve = true 會在 getIdles 內部使用樂觀鎖
		$idleItems = $fairwayService->getIdles($condition, !$isPreview, false);

		$idleItemsWithId = [];
		foreach ($idleItems as $idleItem) {
			$idleItemsWithId[$idleItem->id] = $idleItem;
		}

		$validatedItems = [];
		$totalFairwayAmount = 0;
		$lastFairwayType = null;
		foreach ($items as $row) {
			if (!isset($idleItemsWithId[$row[ReservationItem::FIELD_FAIRWAY_ID]])) {
				$errors[] = '球道 ID: ' . $row[ReservationItem::FIELD_FAIRWAY_ID] . ' 找不到對應的資料';
				continue;
			}
			$idleFairway = $idleItemsWithId[$row[ReservationItem::FIELD_FAIRWAY_ID]];
			$fairwayType = $idleFairway->fairwaytype;
			$lastFairwayType = $fairwayType;

			// 🔒 FairwayService 已經檢查過可用性，這裡直接使用結果
			if ($idleFairway->available != FairwayService::AVAILABLE_FULLY_AVAILABLE) {
				$errors[] = "球道 {$idleFairway->number} 已被預約";
				continue;
			}

			$row[ReservationItem::FIELD_DESCRIPTION] = "球道" . $idleFairway->number;
			// 放上價錢
			$price = round($fairwayType->price);
			$perpersonfee = round($fairwayType->perpersonfee) ?? 0;
			$giftedballs = round($fairwayType->giftedballs);
			$hours = DatePeriodService::getHours($eStarttimeObj, $eEndtimeObj, $store->rentminhours);
			// 球道單價
			$row[ReservationItem::FIELD_PRICE] = $price;
			$row[ReservationItem::FIELD_PERPERSONFEE] = $perpersonfee;
			$row[ReservationItem::FIELD_GIFTEDBALLS] = $giftedballs;
			$row[ReservationItem::FIELD_TOTALGIFTEDBALLS] = $giftedballs * $hours;
			// // 總人頭費 = 人頭費 * (使用人數-免人頭費人數);
			// $perpersonfee = round($fairwayType->perpersonfee);
			// $freeperpersonfeenumberofpeople = round($fairwayType->freeperpersonfeenumberofpeople);
			// $peopleCount = ($row[ReservationItem::FIELD_NUMBEROFPEOPLE] - $freeperpersonfeenumberofpeople);
			// $peopleCount = ($peopleCount > 0) ? $peopleCount : 0;
			// $row[ReservationItem::FIELD_TOTALPERPERSONFEE] = $perpersonfee * $peopleCount;
			$row[ReservationItem::FIELD_NUMBEROFPEOPLE] = 0; // 由預約單依總人數計算，所以明細內預設為0 即可
			$row[ReservationItem::FIELD_TOTALPERPERSONFEE] = 0; // 由預約單依總人數計算，所以明細內預設為0 即可
			// 球道總費用 = 球道單價 X 小時數
			$row[ReservationItem::FIELD_TOTALFAIRWAYFEE] = $price * $hours;
			$row[ReservationItem::FIELD_SUBTOTAL] = $row[ReservationItem::FIELD_TOTALFAIRWAYFEE] + $row[ReservationItem::FIELD_TOTALPERPERSONFEE];
			$totalFairwayAmount += $row[ReservationItem::FIELD_SUBTOTAL];
			$validatedItems[] = $row;
		}



		// 2.計算人頭費
		$perpersonfee = round($lastFairwayType->perpersonfee) ?? 0;
		$suggestedpeople = round($lastFairwayType->suggestedpeople); // 球道建議使用人數
		$freeperpersonfeenumberofpeople = round($lastFairwayType->freeperpersonfeenumberofpeople) ?? 0;

		// 2.1 球道人數上限
		$fairwayCount = count($items);
		$maxNumberOfPeople = $suggestedpeople * $fairwayCount; // 預約的全部球道最大允許的人數 = 建議人數 * 預約的球道數量
		if ($totalNumberOfPeople > $maxNumberOfPeople) {
			$errors[] = ["總人數為 {$totalNumberOfPeople} 人，已超過上限 {$maxNumberOfPeople} 人。"];
		}

		// 2.2 應付人頭費人數計算
		$freePersonCount = $freeperpersonfeenumberofpeople * $fairwayCount;
		$shouldPersonalFeeCount = 0;
		if ($totalNumberOfPeople > $freePersonCount) {
			// 總人頭 > 免費人頭 表示需要計算人頭費
			$shouldPersonalFeeCount = $totalNumberOfPeople - $freePersonCount;
		}

		if ($shouldPersonalFeeCount > $totalNumberOfPeople) {

			// 應該免人頭費的數量 > 預約的人數
			// 情境：@球道第 1人免費
			// 2 個球道 3 個人預約  => 免人頭費數量 2 = 2 個球道 * 1 人免費 
			// 3 個球道 2 個人預約  => 免人頭費數量 2 = 3 個球道 * 1 人免費，但因為只有 2 個人，所以這 2 個人都免費

			$shouldPersonalFeeCount = $totalNumberOfPeople;
		}
		// 2.2 總人頭費 = 應付人頭費數量*人頭費
		$totalPersonFee = $shouldPersonalFeeCount * $perpersonfee;


		if (!empty($errors) && !$isPreview) {
			throw ValidationException::withMessages($errors);
		}



		$itemList = new ReservationItemList();
		$itemList->items = $validatedItems;
		$itemList->totalFairwayFee = $totalFairwayAmount;
		$itemList->totalPersonFee = $totalPersonFee;
		$itemList->totalamount = $totalFairwayAmount + $totalPersonFee;
		$itemList->errors = $errors;

		return $itemList;
	}

	public function setTransactionToken(Reservation $reservation)
	{
		// 生成隨機 Token
		$token = $reservation->serialno . $reservation->id;
		// 儲存 Token 到資料庫（如果有必要的話）
		$reservation->update([Reservation::FIELD_TRANSACTIONTOKEN => Hash::make($token)]);
		return $reservation->fresh();
	}

	/**
	 * 計算優惠券折扣金額
	 *
	 * @param Coupon $coupon
	 * @param ReservationItemList $itemList 品項清單
	 * @return int
	 */
	function calculateDiscountAmount(Coupon $coupon, ReservationItemList $itemList, $accountsreceivable)
	{

		// coupon 的 fairway type 與預約的球道分類一致才能預約
		$fairwayTypeIds = $coupon->fairwaytypes->pluck(CouponFairwayType::FIELD_FAIRWAYTYPE_ID)->toArray();
		$fairwayTypeNames = FairwayTypeService::getNames($fairwayTypeIds);
		$fTypeError = [];

		foreach ($itemList->items as $item) {
			$fairway = Fairway::find($item[ReservationItem::FIELD_FAIRWAY_ID]);
			if (!in_array($fairway->fairwaytype_id, $fairwayTypeIds)) {
				$fTypeError[] = $this->getFairwayTypeErrorMessage($fairway, '優惠券', $fairwayTypeNames);
			}
		}

		if (!empty($fTypeError)) {
			throw ValidationException::withMessages($fTypeError);
		}


		switch ($coupon->type) {
			case Coupon::TYPE_FREE:
				$discountAmount = $accountsreceivable;
				// $discountAmount = $itemList->totalamount;
				break;
			case Coupon::TYPE_PRICE_OFF:
				// 折價優惠 就像是折價優惠 EX: 訂單折 100 元之類的
				$discountAmount = $coupon->discountamount;
				break;
			case Coupon::TYPE_DISCOUNT:
				// $discountAmount = $itemList->totalamount * $coupon->discountrate;
				$discountAmount = $accountsreceivable  * $coupon->discountrate;
				break;
			case Coupon::TYPE_HOURS_OFF:
				// 需要開始結束時間，所有球道單價
				$coupon->discounthours;
				$discountAmount = 0;
				foreach ($itemList->items as $item) {
					$discountAmount += $item[ReservationItem::FIELD_PRICE] * $coupon->discounthours;
				}

				break;
			default:
				$discountAmount = 0;
				break;
		}
		return $discountAmount;
	}

	function getFairwayTypeErrorMessage(Fairway $fairway, $fairwayTypeOwner, $fairwayTypeNames)
	{
		return "請更換球道（" . FairwayType::find($fairway->fairwaytype_id)->name . " 編號：" . $fairway->number  . "） ，" . $fairwayTypeOwner . "僅可用在：" . $fairwayTypeNames;
	}

	// /**
	//  * 取得合理的預計時間 (秒數不列入計算)
	//  * @param DateTime $datetime
	//  * @return DateTime
	//  */
	// public static function getValidExpectTime(DateTime $datetime)
	// {
	//     $format = "Y-m-d H:i:00";
	//     $endTimeStr = $datetime->format($format);
	//     return DateTime::createFromFormat($format, $endTimeStr);
	// }

	function getNewSerialno(Reservation $reservation)
	{
		$dateStr =  $reservation->created_at->format('Ymd');
		$id = $reservation->id;
		$serialno =  intval($dateStr) + $id;
		$baseSerialno = strtoupper(base_convert($serialno, 10, 26));
		// 格式: EX: 2022-01-05 15:16 => 220105xxxx
		return InvoiceCode::RESERVATION . substr($dateStr, 2) . sprintf('%08s', $baseSerialno);
	}

	function show(Reservation $reservation)
	{
		$reservation = $this->getWithStateDisplayName($reservation);
		$reservation->payment = Payment::reservation($reservation->id)->first(); // 顯示 payment
		// 取得 coupon
		$reservation->coupon;
		// 取得使用的會員儲值資料
		$reservation->membertopup;
		if (!empty($reservation->membertopup)) {
			$reservation->membertopup->membertopupplan;
		}

		$reservation->items->map(function ($item) {
			$item->fairway;
			$item->fairway->fairwaytype;
			$item->qrlockqrcodedata = null;
			if (!empty($item->qrlockqrcode)) {
				$item->qrlockqrcodedata = QRLockService::getQRCodeData($item->qrlockqrcode, true);
				if (!empty($item->qrlockqrcodedata)) {
					$item->qrlockqrcodedata = 'data:image/png;base64,' .   $item->qrlockqrcodedata;
				}
			}
			return $item;
		});
		return $reservation;
	}

	/**
	 * 付款
	 *
	 * @param Reservation $reservation
	 * @param string $paymentMethod 付款方式
	 * @param ReservationPaymentLog $log
	 * @param string $refNo 綠界訂單編號
	 * @param string $payload
	 * @return Reservation
	 */
	function payAndSetQRLockCode(Reservation $reservation, $paymentMethod, ReservationPaymentLog $log = null, $refNo = null, $payload  = null)
	{
		if ($reservation->state != Reservation::STATE_NEW) {
			throw new Exception("當狀態為待付款，才能執行");
		}

		$callback = function () use ($reservation, $paymentMethod, $log, $refNo, $payload) {
			// 使用付款單付款
			switch ($paymentMethod) {
				case Payment::PAYMENTMETHOD_CREDITCARD:
					if (empty($log)) {
						throw new Exception("信用卡付款須帶入付款紀錄");
					}

					if (empty($refNo)) {
						throw new Exception("信用卡付款，請帶入第三方金流的參考單據編號");
					}

					if (empty($payload)) {
						throw new Exception("信用卡付款，請帶入第三方金流資料 Json");
					}
					$this->paymentService->payReservationByCreditCard($log, $refNo, $payload);
					break;
				case Payment::PAYMENTMETHOD_CASH:
					$this->paymentService->payReservation($reservation, $paymentMethod);
					break;
				default:
					$this->paymentService->payReservation($reservation, $paymentMethod);
					break;
			}

			// 更新付款狀態
			$paidamount = Payment::reservation($reservation->id)
				->where(Payment::FIELD_PAYMENTSTATUS, Payment::PAYMENTSTATUS_PAID)->sum('amount');
			$accountsreceivable = round($reservation->totalamount) - round($paidamount);
			if ($accountsreceivable <= 0) {
				$reservation->update(
					[
						Reservation::STATE => Reservation::STATE_PAID,
						Reservation::SETTLEDSTATE => Reservation::SETTLEDSTATE_SETTLED
					]
				);
			}

			// 建立狀態時間
			return $reservation->refresh();
		};
		$payRes = DB::transaction($callback);

		// 付款後，立即產生QRLockData
		try {
			// $reservation->update(['qrlock_process_status' => 'pending']);
			// dispatch(new SetQRLockDataJob($reservation->id))->delay(now()->addSeconds(5));
			$this->setQRLockData($reservation);
		} catch (\Throwable $th) {
			Log::error($th->getMessage(), $th->getTrace());
		}

		return $payRes;
	}


	/**
	 * 付款失敗
	 *
	 * @param Reservation $reservation
	 * @param string $paymentMethod 付款方式
	 * @param ReservationPaymentLog $log
	 * @param string $refNo 綠界訂單編號
	 * @param integer $payload
	 * @param string $failReason
	 * @return Reservation
	 */
	function payFail(Reservation $reservation, $paymentMethod, ReservationPaymentLog $log = null, $refNo, $payload, $failReason)
	{
		if ($reservation->state != Reservation::STATE_NEW) {
			throw new Exception("當狀態為待付款，才能執行");
		}

		$callback = function () use ($reservation, $paymentMethod, $log, $refNo, $payload, $failReason) {
			// if (!empty($log)) {
			// 就算沒有 log 也要存失敗訊息在 payment
			$paymentService = new PaymentService();
			$paymentService->payFailByReservation($reservation, $paymentMethod, $failReason, $log,  $refNo, $payload);
			// }
			return $reservation->refresh();
		};

		return DB::transaction($callback);
	}

	/**
	 * 退款方式
	 *
	 * @param Reservation $reservation
	 * @param string $refundreason 退款原因
	 * @return Reservation
	 */
	function refund(Reservation $reservation, $refundreason)
	{

		$callback = function () use ($reservation, $refundreason) {

			// 還原儲值
			if (round($reservation->paidtopup) > 0) {
				$this->topupService->rollbackTopupByReservation($reservation, '取消預約單');
			}

			// 取得付款單
			$payments = $this->paymentService->getArrayByReservationId($reservation->id);
			if (empty($payments)) {
				return $reservation;
			}

			foreach ($payments as $payment) {

				if ($payment->paymentstatus == Payment::PAYMENTSTATUS_UNPAID) {
					// 沒有付錢不需要退錢
					continue;
				}

				if ($payment->refundstatus == Payment::REFUNDSTATUS_REFUNED) {
					// throw new Exception("已退款，不可重複退款");
					continue;
				}

				if ($payment->receiptstatus == Payment::RECEIPTSTATUS_ISSUED) {
					// 判斷是否可作廢
					$this->paymentService->invalidReceipt($payment, $refundreason);
				}

				switch ($payment->paymentmethod) {
					case Payment::PAYMENTMETHOD_CREDITCARD:
						// 刷退
						$paymentLog = ReservationPaymentLog::where(
							ReservationPaymentLog::FIELD_PROVIDERTRADENO,
							$payment->paymentrefno
						)->where(ReservationPaymentLog::FIELD_RESERVATION_ID, $reservation->id)->first();

						$this->cardRefundService->refund(
							$paymentLog->serialno,          // 付款記錄編號
							$paymentLog->providertradeno,   // 綠界交易編號
							$paymentLog->receivedamountdiff // 當初支付的金額
						);
						break;
					default:
						# code...
						break;
				}

				// 設定付款單狀態
				$this->paymentService->setRefunded($payment, $refundreason);
			}

			// 更新預約單狀態
			return $reservation->fresh();
		};

		return DB::transaction($callback);
	}


	function setQRLockData(Reservation $reservation)
	{
		// 球道有幾個，QRCode 就要有幾個
		// 預約單如果預約多個球道，每個球道就不同 QRCode，不適合一次發，
		// 因為刷QRCode 是直接發球下來不是球盒，若預約3個球道 12 盒球，1盒 30顆的話，一個QRCode 一次刷完領全部球太多

		// 設定球盒機密碼是可以給全部的球盒機使用
		$tMachines = TicketMachine::all()->toArray();

		if (empty($tMachines)) {
			throw new Exception("請先建立發球機資料");
		}

		// ✅ 防重複處理檢查
		if ($reservation->isfairwayqrgenerated) {
			Log::info("QRLock 已經產生過，跳過處理", [
				'reservation_id' => $reservation->id,
				'generated_time' => $reservation->fairwayqrgeneratedtime
			]);
			return $reservation;
		}

		// ✅ 檢查是否所有項目都已有 QRLock 資料
		$itemsWithoutQRLock = ReservationItem::where('reservation_id', $reservation->id)
			->where(function ($query) {
				$query->whereNull('qrlockbook')
					->orWhereNull('qrlockpassword')
					->orWhereNull('qrlockqrcode');
			})
			->get();

		if ($itemsWithoutQRLock->isEmpty()) {
			Log::info("所有項目都已有 QRLock 資料，直接設定完成狀態", [
				'reservation_id' => $reservation->id
			]);

			return $this->setQRLockCodeGenerated($reservation);
		}

		$firstQRLockId = $tMachines[0][TicketMachine::FIELD_QRLOCK_QRID];
		$otherQRLockIds = [];

		foreach ($tMachines as $machine) {
			$otherQRLockIds[] = $machine[TicketMachine::FIELD_QRLOCK_QRID];
		}

		$dispenderIdsStr = implode("=", $otherQRLockIds);
		$qrLockSyncId = !empty($otherQRLockIds) ? $dispenderIdsStr : null;
		$startTime = new DateTime($reservation->expectstarttime);
		$endTime = new DateTime($reservation->expectendtime);
		$now = new DateTime();

		if ($endTime < $now) {
			throw new Exception("預約單的結束時間必須大於目前時間");
		}

		// ✅ 只處理還沒有 QRLock 資料的項目
		foreach ($itemsWithoutQRLock as $item) {
			$remark = $reservation->serialno . "-" . $item->fairway->number;
			$times = $item->totalgiftedballs;

			Log::info("產生 QRLock 資料", [
				'reservation_id' => $reservation->id,
				'item_id' => $item->id,
				'fairway_number' => $item->fairway->number
			]);

			$qrLockPwdCreator = new ContractPasswordCreator($firstQRLockId, $startTime, $endTime, $remark, $qrLockSyncId, $times);
			list($book, $password) = $qrLockPwdCreator->create();

			$qrLockPwdQRCodeGenerator = new ContractPasswordQRCodeGenerator($firstQRLockId, $password);
			$qrcode = $qrLockPwdQRCodeGenerator->generate();

			$this->_setItemQRLockData($item, $book, $password, $qrcode);
		}

		$this->setQRLockCodeGenerated($reservation);
		return $reservation;
	}

	/**
	 * 設定預約單 QRLock 資料
	 * 
	 * @param ReservationItem $item
	 * @param string $qrLockBook QRLock 門禁單號
	 * @param string $qrLockPassword QRLock 門禁密碼
	 * @param string $qrcode QRLock 門禁qrcode
	 */
	private function _setItemQRLockData(ReservationItem $item, $qrLockBook, $qrLockPassword, $qrcode)
	{

		// 設定預約單 QRLock 資料
		$item->qrlockbook = $qrLockBook;
		$item->qrlockpassword = $qrLockPassword;
		$item->qrlockqrcode = $qrcode;
		$item->update();

		return $item->fresh();
	}

	function setQRLockCodeGenerated(Reservation $reservation)
	{

		// 當所有球道都設定完 QRLock 後，就設定為已完成
		$notReadyCount = ReservationItem::where(ReservationItem::FIELD_RESERVATION_ID, $reservation->id)->where(function ($query) {
			$query->whereNull(ReservationItem::FIELD_QRLOCKBOOK)
				->whereNull(ReservationItem::FIELD_QRLOCKPASSWORD)
				->whereNull(ReservationItem::FIELD_QRLOCKQRCODE);
		})->count();

		if (empty($notReadyCount)) {
			// $reservation->state = Reservation::STATE_COMPLETED; completed 由系統判定已付款並過期的預約單才會更換成完成
			$reservation->isfairwayqrgenerated = 1;
			$reservation->fairwayqrgeneratedtime = date('Y-m-d H:i:s');
			$reservation->update();
		}

		return $reservation->fresh();
	}

	function completeByUser(Reservation $reservation, User $user)
	{
		$reservation->state = Reservation::STATE_COMPLETED;
		$reservation->selfcompleted = 1;
		$reservation->selfcompleteduser_id = $user->id;
		$reservation->selfcompletedtime = date('Y-m-d H:i:s');
		$reservation->update();
		return true;
	}

	function complete(Reservation $reservation)
	{
		$reservation->state = Reservation::STATE_COMPLETED;
		$reservation->update();
		return true;
	}

	/**
	 * 已付款且過期的預約完成
	 *
	 * @return void
	 */
	function completePaidExpireds()
	{
		$today = new DateTime();
		$today->setTime(0, 0, 0);
		$todayStr = $today->format("Y-m-d H:i:s");
		$reservations = Reservation::where(Reservation::STATE, Reservation::STATE_PAID)->where(
			Reservation::EXPECTSTARTTIME,
			'<',
			$todayStr
		)->get();

		$total = count($reservations);
		echo 'complete expired reservations expectstarttime less than ' . $todayStr . ' total has ' . $total . "\n";
		$adminUser = User::find(1);
		foreach ($reservations as $reservation) {
			$this->complete($reservation, $adminUser);
			echo 'reservation: ' . $reservation->id . ' expectstarttime: ' . $reservation->expectstarttime . ' state: ' . $reservation->state . " now is completed." . "\n";
		}
	}

	/**
	 * 取消 n 天前未完成的單 (Task Scheduling 使用)
	 *
	 * @param int $minutes 分鐘
	 * @return void
	 */
	function cancelNotPaidByMinutes(int $minutes)
	{

		$minutesago = new DateTime();
		// var_dump($minutesago);
		$minutesago->sub(new DateInterval('PT' . $minutes . 'M'));
		// var_dump($minutesago);
		$minutesagoStr = $minutesago->format('Y-m-d H:i:s');

		$reservations = Reservation::where(Reservation::FIELD_SOURCE, Reservation::SOURCE_FRONTEND)->where(Reservation::STATE, Reservation::STATE_NEW)->where(
			Reservation::FIELD_CREATED_AT,
			'<=',
			$minutesagoStr
		)->get();

		$total = count($reservations);
		echo 'cancel expired reservations expectstarttime less than ' . $minutesagoStr . ' total has ' . $total . "\n\n";
		foreach ($reservations as $reservation) {

			// 若超過 n 分鐘沒有付款則自動清空、若付款失敗則 n 分鐘後清空

			$latestLog  = $reservation->paymentlogs()->orderBy(ReservationPaymentLog::UPDATED_AT, 'desc')->first();
			$shouldCancel = true;
			if (!empty($latestLog)) {
				// 可能正在付款所以先不用取消
				$shouldCancel = false;
			}
			$reservationMsg = "reservation: {$reservation->serialno} ({$reservation->id})";
			if ($reservation->payment) {
				// 若有付款單，則判斷是否付款失敗
				$payment = $reservation->payment;
				$paymentdateTimeStr = '無';
				$paymentdateTime = null;
				if (!empty($payment->paymentdate)) {
					$paymentdateTime = new DateTime($payment->paymentdate);
					$paymentdateTimeStr = $paymentdateTime->format("Y-m-d H:i:s");
					// if ($payment->paymentstatus == Payment::PAYMENTSTATUS_FAILED) {
					if ($paymentdateTime > $minutesago) {
						$shouldCancel = false;
					} else {
						// 付款時間超過 n 分鐘就 cancel
						$shouldCancel = true;
					}
					// }
				}



				$shouldCancelStr = ($shouldCancel == true) ? 'true' : 'false';
				echo "{$reservationMsg} has payment. paymentstatus: {$payment->paymentstatus} paymenttime: " . $paymentdateTimeStr . " minutes ago: {$minutesagoStr} shouldCancel: {$shouldCancelStr} \n";
			} else {
				echo "{$reservationMsg}  no payment." . "\n";
			}

			if ($shouldCancel) {
				$this->cancel($reservation, '已經過期 ' . $minutes . ' 分鐘，系統自動取消');
				echo "{$reservationMsg}  expectstarttime: " . $reservation->expectstarttime . ' state: ' . $reservation->state . " now is canceled." . "\n";
			}
		}
	}

	/**
	 * 取消 n 天前未完成的單 (Task Scheduling 使用)
	 *
	 * @param int $days 
	 * @return void
	 */
	function cancelNewExpired(int $days)
	{

		$dayago = new DateTime();
		$dayago->setTime(00, 00, 00);
		// var_dump($dayago);
		$dayago->sub(new DateInterval('P' . $days . 'D'));
		// var_dump($dayago);
		$dayagoStr = $dayago->format('Y-m-d H:i:s');
		$reservations = Reservation::where(Reservation::STATE, Reservation::STATE_NEW)->where(
			Reservation::EXPECTSTARTTIME,
			'<=',
			$dayagoStr
		)->get();

		$total = count($reservations);
		echo 'cancel expired reservations expectstarttime less than ' . $dayagoStr . ' total has ' . $total . "\n";
		foreach ($reservations as $reservation) {
			$this->cancel($reservation, '已經過期 ' . $days . ' 天，系統自動取消');
			echo 'reservation: ' . $reservation->id . ' expectstarttime: ' . $reservation->expectstarttime . ' state: ' . $reservation->state . " now is canceled." . "\n";
		}
	}

	/**
	 * 驗證消費者是否可以編輯預約單
	 *
	 * @param Reservation $reservation
	 * @param integer $hours
	 * @return boolean
	 */
	public static function canModifyBeforeHours(Reservation $reservation, int $hours): bool
	{
		try {
			$now = new DateTime();
			$expectStartTime = new DateTime($reservation->expectstarttime);
			$interval = $now->diff($expectStartTime);
			$totalHours = ($interval->days * 24) + $interval->h;

			return $totalHours >= $hours && $now < $expectStartTime;
		} catch (Exception $e) {
			error_log('Error: ' . $e->getMessage());
			return false;
		}
	}

	/**
	 * 取得預約單網址代碼
	 * @param int $length 亂碼長度
	 * @return string
	 */
	public static function getRandomCode($length)
	{
		$bytes = openssl_random_pseudo_bytes($length * 2);

		return substr(str_replace(['/', '+', '='], '', base64_encode($bytes)), 0, $length);
	}

	public static function setSmsId(Reservation $reservation, $smsId)
	{

		$reservation->sms_id = $smsId;
		$reservation->update();
		return $reservation->fresh();
	}

	private static function _getDisplayStateName(Reservation $reservation)
	{
		switch ($reservation->state) {
			case Reservation::STATE_PAID:
				if (self::inProgress($reservation)) {
					return '進行中';
				}
				return '已付款';
			case Reservation::STATE_COMPLETED:
				return '已完成';
			case Reservation::STATE_NEW:
				return '未完成';
			case Reservation::STATE_CANCELED:
				return '已取消';

			default:
				return '未定義';
		}
	}

	function getWithStateDisplayName(Reservation $reservation)
	{
		$reservation->statedisplayname = self::_getDisplayStateName($reservation);
		return $reservation;
	}

	public static function inProgress(Reservation $reservation)
	{
		try {
			// 獲取當前時間
			$now = new DateTime();

			// 將 expectstarttime 和 expectendtime 轉換為 DateTime 物件
			$expectStartTime = new DateTime($reservation->expectstarttime);
			$expectEndTime = new DateTime($reservation->expectendtime);

			// 判斷目前時間是否介於開始與結束時間之間
			return $now >= $expectStartTime && $now <= $expectEndTime;
		} catch (Exception $e) {
			// 如果資料無效，記錄日誌並回傳 false
			error_log('無效的預約時段: ' . $e->getMessage());
			return false;
		}
	}

	public function getSearchStates()
	{
		return [
			['id' => Reservation::SEARCH_STATE_PAID, 'name' => '已付款'],
			['id' => Reservation::SEARCH_STATE_IN_PROGRESS, 'name' => '進行中'],
			['id' => Reservation::SEARCH_STATE_COMPLETED, 'name' => '已完成'],
			['id' => Reservation::SEARCH_STATE_NEW, 'name' => '未完成'],
			['id' => Reservation::SEARCH_STATE_CANCELED, 'name' => '已取消']
		];
	}

	/**
	 * 將分鐘轉換為小時分鐘格式
	 * 
	 * @param int $minutes 總分鐘數
	 * @return string 格式化的時間字串，例如 "2 小時 10 分鐘"
	 */
	public static function formatMinutes($minutes)
	{
		if ($minutes < 0) {
			return '0 分鐘';
		}

		$hours = intval($minutes / 60);
		$remainingMinutes = $minutes % 60;

		$result = '';

		if ($hours > 0) {
			$result .= $hours . ' 小時';
		}

		if ($remainingMinutes > 0) {
			if ($hours > 0) {
				$result .= ' ';
			}
			$result .= $remainingMinutes . ' 分鐘';
		}

		if ($hours === 0 && $remainingMinutes === 0) {
			$result = '0 分鐘';
		}

		return $result;
	}
}
