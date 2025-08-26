<?php

namespace App\Http\Controllers\api\admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAdminReservationRequest;
use App\Http\Requests\UpdateAdminReservationRequest;
use App\Http\Requests\PreviewReservationRequest;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\ReservationPaymentLog;
use App\Services\PaymentService;
use App\Services\ReservationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ReservationController extends Controller
{

	private $reservationService = null;
	private $paymentService = null;
	const SEARCH_RECEIPT_NUMBER = 'receiptnumber';
	const SEARCH_EXPECTSTARTTIME_START = 'expectstarttimestart';
	const SEARCH_EXPECTSTARTTIME_END = 'expectstarttimeend';
	const SEARCH_EXPECTENDTIME_START = 'expectendtimestart';
	const SEARCH_EXPECTENDTIME_END = 'expectendtimeend';
	const SEARCH_CREATEDAT_START = 'createdatstart';
	const SEARCH_CREATEDAT_END = 'createdatend';
	const SEARCH_FAIRWAYTYPE_ID = 'fairwaytype_id';
	public function __construct(ReservationService $reservationService, PaymentService $paymentService)
	{
		$this->reservationService = $reservationService;
		$this->paymentService = $paymentService;
	}
	/**
	 * Display a listing of the resource.
	 */
	public function index(Request $request)
	{
		// 編號、發票、金流單號?、訂位人 電話、信箱、備註、預約開始/結束、下單開始/結束、
		// 訂單狀態: 待付款、已付款、進行中、已完成、已取消、未完成、(多選)
		// couponcode, topupcode
		$count = $request->count ?? 10;


		$data = Reservation::ofSerialnoLike($request->get(Reservation::SERIALNO))
			->ofRenterNameLike($request->get(Reservation::MEMBERNAME))
			->ofRenterCellphoneLike($request->get(Reservation::MEMBERCELLPHONE))
			->ofRenterEmailLike($request->get(Reservation::MEMBEREMAIL))
			->ofState($request->get(Reservation::STATE))
			->ofSource($request->get(Reservation::FIELD_SOURCE))
			->ofCreatedAtPeriod($request->get(self::SEARCH_CREATEDAT_START), $request->get(self::SEARCH_CREATEDAT_END))
			->ofExpectStartPeriod($request->get(self::SEARCH_EXPECTSTARTTIME_START), $request->get(self::SEARCH_EXPECTSTARTTIME_END))
			->ofExpectEndPeriod($request->get(self::SEARCH_EXPECTENDTIME_START), $request->get(self::SEARCH_EXPECTENDTIME_END))
			->ofTopupCode($request->get(ReservationService::ACTION_FIELD_TOPUPCODE))
			->ofCouponCode($request->get(ReservationService::ACTION_FIELD_COUPONCODE))
			->ofFairwayTypeId($request->get(self::SEARCH_FAIRWAYTYPE_ID))
			->where(function ($query) use ($request) {
				$receiptnumber = $request->get(self::SEARCH_RECEIPT_NUMBER);
				if ($receiptnumber) {
					$reservationIds = Payment::ofReferType(Reservation::REFERTYPE)
						->ofReceiptNumberLike($receiptnumber)
						->pluck(Payment::FIELD_REFER_ID)->toArray();
					$query->whereIn('id', $reservationIds);
				}

				$processmemo = $request->get(Reservation::PROCESSMEMO);
				if ($processmemo) {
					$query->where(Reservation::PROCESSMEMO, 'likc', "%$processmemo%");
				}
			})->orderBy(Reservation::FIELD_CREATED_AT, 'desc')->paginate($count);

		// 加入狀態中文名稱
		$data->map(function ($reservation) {
			$reservation->createduser;
			$reservation->modifieduser;
			$reservation->canceleduser;
			$reservation->items->map(function ($item) {
				$item->fairway;
				$item->fairway->fairwaytype;
				return $item;
			});
			return $this->reservationService->getWithStateDisplayName($reservation);
		});

		return response()->json($data);
	}

	public function getSearchStates(Request $request)
	{
		$data = $this->reservationService->getSearchStates();
		return response()->json($data);
	}

	/**
	 * Store a newly created resource in storage.
	 */
	public function store(StoreAdminReservationRequest $request)
	{
		//儲存預約單
		$info = $request->validated();
		$items = $info['items'];
		$payment = $info['payment'];
		unset($info['items']);
		unset($info['payment']);
		$payment[Payment::FIELD_PAYMENTMETHOD] = Payment::PAYMENTMETHOD_CASH;

		$data = $this->reservationService->reserve($info, $items, $payment, Reservation::SOURCE_BACKEND);
		return response()->json($data);
	}


	public function previewReservation(PreviewReservationRequest $request)
	{
		$info = $request->validated();

		$items = $info['items'];
		unset($info['items']);
		$payment = [];
		$payment[Payment::FIELD_PAYMENTMETHOD] = Payment::PAYMENTMETHOD_CASH;
		$payment[Payment::FIELD_RECEIPTISSUETYPE] = null;

		// 判斷是否可預約，若帶入 reservation_id 表示正在編輯預約單，此時需略過該筆預約，以確保原本已選的球道仍可被該預約使用
		$ignoreReservation = null;
		$ignoreReservationId = $request->get('reservation_id') ?? null;
		if (is_numeric($ignoreReservationId)) {
			$ignoreReservation = Reservation::find($ignoreReservationId);
		}

		$orderInfo = $this->reservationService->displayPrepareReservationData($info, $items, $payment, Reservation::SOURCE_BACKEND, true, $ignoreReservation);
		return response()->json($orderInfo);
	}

	/**
	 * Display the specified resource.
	 */
	public function show(Reservation $reservation)
	{
		$reservation = $this->reservationService->show($reservation);
		$reservation->createduser;
		$reservation->modifieduser;
		$reservation->canceleduser;
		return response()->json($reservation);
	}

	/**
	 * Update the specified resource in storage.
	 */
	public function update(UpdateAdminReservationRequest $request, Reservation $reservation)
	{
		$info = $request->validated();

		$items = $info['items']??[];
		unset($info['items']);
		$payment = $info['payment']??[];
		unset($info['payment']);

		$data = $this->reservationService->update($reservation, $info, $items, $payment, Reservation::SOURCE_BACKEND);
		return response()->json($data);
	}

	const ACTION_CANCEL_FIELD_REFUND = 'refund';
	/**
	 * 
	 * Remove the specified resource from storage.
	 */
	public function destroy(Request $request, Reservation $reservation)
	{
		$validated = $request->validate([
			Reservation::CANCELREASON => 'required',
			self::ACTION_CANCEL_FIELD_REFUND => 'required|bool',
		]);

		// 取消預約單
		$reservation = $this->reservationService->cancel($reservation, $validated[Reservation::CANCELREASON],  $validated[self::ACTION_CANCEL_FIELD_REFUND]);

		return response()->json($reservation);
	}

	public function pay(Request $request, Reservation $reservation)
	{

		$reservation = $this->reservationService->payAndSetQRLockCode($reservation, Payment::PAYMENTMETHOD_CASH);

		return response()->json($reservation);
	}

	public function reserveAndPay(StoreAdminReservationRequest $request)
	{
		//儲存預約單
		$info = $request->validated();
		$items = $info['items'];
		$payment = $info['payment'];
		unset($info['items']);
		unset($info['payment']);
		$payment[Payment::FIELD_PAYMENTMETHOD] = Payment::PAYMENTMETHOD_CASH; // 預設是用現金付款
		// 預約
		$reservation = $this->reservationService->reserve($info, $items, $payment, Reservation::SOURCE_BACKEND);
		//支付
		$reservation = $this->reservationService->payAndSetQRLockCode($reservation, Payment::PAYMENTMETHOD_CASH);

		return response()->json($reservation);
	}

	public function refund(Request $request, Reservation $reservation)
	{
		$validated = $request->validate([
			'type' => ['required', 'string'],
			'refundreason' => ['required', 'string'],
		]);

		$data = $this->reservationService->refund($reservation, $validated['type'], $validated['refundreason']);
		return response()->json($data);
	}

	public function complete(Request $request, Reservation $reservation)
	{

		$data = $this->reservationService->completeByUser($reservation, $request->user());
		return response()->json($data);
	}
}
