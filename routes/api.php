<?php

use App\Http\Controllers\api\admin\CouponController;
use App\Http\Controllers\api\admin\FairwayController;
use App\Http\Controllers\api\admin\FairwayInvController;
use App\Http\Controllers\api\admin\FairwayTypeController;
use App\Http\Controllers\api\admin\FloorController;
use App\Http\Controllers\api\auth\AuthController;
use App\Http\Controllers\api\admin\MemberController;
use App\Http\Controllers\api\admin\MemberTopupController;
use App\Http\Controllers\api\admin\MemberTopupManageController;
use App\Http\Controllers\api\admin\MemberTopupPlanController;
use App\Http\Controllers\api\admin\PaymentController;
use App\Http\Controllers\api\admin\ReservationController;
use App\Http\Controllers\api\admin\ReservationPaymentLogController;
use App\Http\Controllers\api\admin\UserController as AdminUserController;
use App\Http\Controllers\api\admin\StoreController;
use App\Http\Controllers\api\public\MemberController as PublicMemberController;
use App\Http\Controllers\api\public\ReservationController as PublicReservationController;
use App\Http\Controllers\api\public\ReservationPaymentLogController as PublicReservationPaymentLogController;
use App\Http\Controllers\api\public\CouponController as PublicCouponController;
use App\Http\Controllers\api\public\FairwayTypeController as PublicFairwayTypeController;
use App\Http\Controllers\api\public\FairwayController as PublicFairwayController;
use App\Http\Controllers\api\public\ReservationQrcodeController as PublicReservationQrcodeController;
use App\Http\Controllers\api\public\StoreController as PublicStoreController;
use App\Http\Middleware\ValidateRouteMemberId;
use App\Services\FairwayTypePhotoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::get('/logo', function () {
	// Email 內容顯示 logo 用，無法直接使用 asset() 取得 public/ 的圖檔，因為前台資料夾 public/ 被前端程式使用。
	return response()->file(public_path('assets/images/logo.png'));
});

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
	return $request->user();
});

// 登入/登出
Route::post('auth/login', [AuthController::class, 'login']); // 登入

// 前台：查詢全部球道分類
Route::get('fairway-types', [PublicFairwayTypeController::class, 'index']);
Route::get('fairway-types/{fairway_type}/photo', [PublicFairwayTypeController::class, 'showPhoto'])->name(FairwayTypePhotoService::ROUTE_NAME_FAIRWAY_TYPE_PHOTO);

// 前台：可預約的球道
Route::get('fairways', [PublicFairwayController::class, 'index']);
// 前台：可預約的球道，交集有空的時段
Route::get('fairways/idle-time-periods', [PublicFairwayController::class, 'getTimePeriods']);
Route::get('fairways/available-time-period', [PublicFairwayController::class, 'getIdleTimePeriods']);

// 前台：球道總覽：樓層>分類>球道
Route::get('fairways/overview', [PublicFairwayController::class, 'indexOverview']);


Route::get('store-info', [PublicStoreController::class, 'show']);
Route::get('receipt-issue-types', [PublicStoreController::class, 'getReceiptIssueTypes']);

// 預定

// 取得會員資料 (裡面帶儲值代碼+手機號碼) 須回傳對應的儲值資料以利查詢儲值代碼的儲值餘額
Route::post('member-info', [PublicMemberController::class, 'show']);


// 前端會員預約	
Route::apiResource('reservations', PublicReservationController::class); // 訂單只預約/能查詢/取消，目前不開放修改
Route::post('reservations/preview', [PublicReservationController::class, 'previewReservation']);
Route::prefix('reservations')->group(function ($router) {
	Route::middleware((['transaction.token']))->group(function ($router) {
		// 下訂
		Route::get('/{reservation}', [PublicReservationController::class, 'show']);
		//目前沒用到 Route::get('/{reservation}/items', [PublicReservationController::class, 'getOrderItems']);
		// - 支付方式: 信用卡
		Route::post('/{reservation}/pay-creditcard', [PublicReservationController::class, 'storeCreditCardToken']);
		Route::post('/{reservation}/pay-creditcard/confirm', [PublicReservationController::class, 'payCreditCardOrder']);
	});
	Route::post('/{reservation}/pay-creditcard/confirm-result', [PublicReservationController::class, 'payCreditCardOrderResult']);
	Route::get('/code/{code}', [PublicReservationController::class, 'showByCode']);
	Route::delete('/code/{code}', [PublicReservationController::class, 'deleteByCode']);
});



// 前端驗證是否可用優惠碼 (先用取得優惠碼即可)
Route::post('/coupon-info', [PublicCouponController::class, 'show']);

Route::middleware('auth:sanctum')->group(function ($router) {
	Route::prefix('auth')->group(function ($router) {
		Route::post('/logout', [AuthController::class, 'logout']);
		Route::get('/me', [AuthController::class, 'me']);
		Route::post('/me/password', [AuthController::class, 'updatePassword']);
	});

	//  管理者後台權限
	Route::prefix('admin')->group(function ($router) {

		Route::apiResource('/users', AdminUserController::class);

		// 會員資料管理
		Route::apiResource('/members', MemberController::class);


		// 會員儲值紀錄(儲值)
		Route::middleware(ValidateRouteMemberId::class)->group(function ($router) {
			Route::apiResource('/members/{member}/topups', MemberTopupController::class);
			Route::get('/members/{member}/topups/{topup}/payments', [MemberTopupController::class, 'indexPayments']);
			Route::delete('/members/{member}/topups/{topup}/payments/{payment}', [MemberTopupController::class, 'cancelPayment']);

			// 會員儲值使用紀錄
			Route::get('/members/{member}/topup-logs', [MemberTopupController::class, 'getLogs']);
		});
		// 會員方案
		Route::apiResource('/member-topup-plans', MemberTopupPlanController::class);
		Route::apiResource('/member-topups', MemberTopupManageController::class);
		Route::get('/members/topups/by-code/{topup_code}', [MemberTopupController::class, 'showByTopupCode']);

		// 店家基本資料 (租借間隔時間、最低租借小時、最常租借小時、平日假日營業時段、服務條款)
		// Route::apiResource('/store-info', StoreController::class, ['only' => ['store', 'show']]);
		Route::post('store-info', [StoreController::class, 'store']);
		Route::get('store-info', [StoreController::class, 'show']);
		Route::post('store-info/termofservice', [StoreController::class, 'storeTermOfService']);
		Route::get('store-info/termofservice', [StoreController::class, 'showTermOfService']);

		// 金流設定(no used)
		// Route::apiResource('/payment-config', StoreController::class, ['only' => ['store', 'show']]);

		// 球道分類管理 (含訂價, 上傳球道分類照片)
		Route::apiResource('/fairway-types', FairwayTypeController::class);
		Route::apiResource('/floors', FloorController::class);
		Route::post('/fairway-types/{fairway_type}/photo', [FairwayTypeController::class, 'uploadPhoto']);
		Route::delete('/fairway-types/{fairway_type}/photo', [FairwayTypeController::class, 'deletePhoto']);

		// 球道管理
		Route::patch('/fairways/update-fairwaytype', [FairwayController::class, 'updateFairwayType']);
		// 球道管理：球道總覽：樓層>分類>球道
		Route::get('fairways/overview', [FairwayController::class, 'indexOverview']);
		Route::get('fairways/available', [FairwayInvController::class, 'index']);
		Route::get('fairways/available-overview', [FairwayInvController::class, 'indexOverview']);

		Route::apiResource('/fairways', FairwayController::class);

		// 後台：預約單管理 >　查詢預約單 > 查詢條件：取得全部預約單查詢狀態
		Route::get('reservations/search-states', [ReservationController::class, 'getSearchStates']);

		// 訂單管理 下訂》付款〉開發票》發簡訊告知 憑 qrcode 兌換賽道的球
		Route::apiResource('reservations', ReservationController::class);
		Route::post('reservations/preview', [ReservationController::class, 'previewReservation']);
		Route::get('reservations/{reservation}/items', [ReservationController::class, 'getOrderItems']);
		Route::get('reservations/{reservation}/payment', [PaymentController::class, 'showByReservation']);

		// 快速預約 (新增並支付)
		Route::post('reservations/reserve-and-pay', [ReservationController::class, 'reserveAndPay']);

		// 開發票 test
		Route::post('reservations/{reservation}/payment/receipt', [PaymentController::class, 'issueReceiptByReservation']);

		// 手動完成訂單
		Route::post('reservations/{reservation}/complete', [ReservationController::class, 'complete']);

		// 取消預約單
		Route::delete('reservations/{reservation}', [ReservationController::class, 'destroy']);

		// 付款
		Route::post('reservations/{reservation}/pay', [ReservationController::class, 'pay']);

		// 退款
		Route::post('reservations/{reservation}/refund', [ReservationController::class, 'refund']);


		Route::get('reservations/{reservation}/paymentlogs', [ReservationPaymentLogController::class, 'index']);

		// 優惠方案
		Route::get('/coupons/types', [CouponController::class, 'indexTypes']);

		Route::apiResource('/coupons', CouponController::class);
	});
});

// 關鍵字英文

/**
 * 
v球道 fairways - 樓層、球道數量 @todo 應該是每個球道一筆資料，這樣下定的時候程式方便用 ID 判斷是哪個球道
v球道分類 fairway type
            功能：可訂價、名稱、是否開啟線上預約、建議人數、人頭費、時租定價、贈送球數、每人收費
v訂單 reservation
v訂單明細 reservation items
            功能:   一筆訂單可定多個球道、以前只能一個球道。(1. 球道預約 2. 時數預約可填寫會員代碼+優惠代碼)、
                    訂單流程：下訂》付款〉開發票》發簡訊告知 憑 qrcode 兌換賽道的球、
                    查詢訂單，⼿動新增訂單，預約⽅式 同前台 依時間或 依球道 可複選球道 @todo 需輸入⼿機號，取得Qrcode提供給客⼾
@todo 要可以設定優惠碼、 
v店家基本資料
v營業時間設定 store 
金流設定 - 先放綠界信用卡、發票也是
v會員資料 members - 以⼿機號碼來辨識會員 @todo 會員資料要有一欄存他是哪個方案的會員
v會員方案(儲值) - (會員可以有不同方案的儲值通常只會是同一個方案的儲值) - 會員每次可以儲值⼀筆⾦額，不同儲值⾦額可設定不同折扣優惠，僅提供後台介⾯供櫃台收款後完成儲值不做線上⾦流
                方案類型、儲值折扣、方案價格、方案名稱、方案說明
v會員儲值紀錄 - 發票、付款方式(先用現金)

v優惠方案 - 可以先留資料表 優惠的頻率可先不做 (選擇球道可以產⽣優惠代碼有以下優惠 1. 整單免費 2. 折扣優惠 3. 折價優惠 4. 折扺時數)
v登入 - 使用者目前就管理者一人
v服務條款 store_contracts

 */
