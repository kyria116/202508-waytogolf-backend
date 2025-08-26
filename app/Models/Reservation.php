<?php

namespace App\Models;

use App\Services\UTCtoAppTime;
use DateTime;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Validator;
use Illuminate\Database\Eloquent\Casts\Attribute;

class Reservation extends Model
{
    use HasFactory, Notifiable;


    // 對應的顯示文字
    const SEARCH_STATE_IN_PROGRESS = 'in_process';
    const SEARCH_STATE_PAID = 'paid';
    const SEARCH_STATE_COMPLETED = 'completed';
    const SEARCH_STATE_NEW = 'new';
    const SEARCH_STATE_CANCELED = 'canceled';

    const REFERTYPE = 'reservation';

    const SOURCE_FRONTEND = 'frontend';
    const SOURCE_BACKEND = 'backend';

    const FIELD_TRANSACTIONTOKEN = 'transactiontoken'; //付款時使用的 access token
    const FIELD_URLCODE = 'urlcode'; // 前台簡訊網址的預約單代碼

    // 狀態類型
    const STATE_NEW = 'new';
    const STATE_PAID = 'paid';  // 已付款
    const STATE_COMPLETED = 'completed'; // 已建立 QRCode 就表示已完成
    const STATE_CANCELED = 'canceled';

    // 結清狀態
    const SETTLEDSTATE_SETTLED = 'settled'; // 付完款就是結清
    const SETTLEDSTATE_UNSETTLED = 'unsettled';

    const SERIALNO = 'serialno';
    const STATE = 'state';
    const SELFCOMPLETED = 'selfcompleted';
    const SELFCOMPLETEDUSER_ID = 'selfcompleteduser_id';
    const SELFCOMPLETEDTIME = 'selfcompletedtime';
    const STORE_ID = 'store_id';
    const EXPECTSTARTTIME = 'expectstarttime';
    const EXPECTENDTIME = 'expectendtime';

    // QRLock 欄位
    const FIELD_ISQRGENERATED = 'isfairwayqrgenerated';


    const TOTALPERPERSONFEE = 'totalperpersonfee';
    const TOTALFAIRWAYFEE = 'totalfairwayfee';
    const TOTALNUMBEROFPEOPLE = 'totalnumberofpeople';
    const ITEMTOTALAMOUNT = 'itemtotalamount';
    const TOPUPDISCOUNTAMOUNT = 'topupdiscountamount';
    const COUPONDISCOUNTAMOUNT = 'coupondiscountamount';
    const PAIDTOPUP = 'paidtopup';
    const TOTALAMOUNT = 'totalamount';
    const SETTLEDSTATE = 'settledstate';
    const RECEIPTISSUETYPE = 'receiptissuetype';
    const PROCESSMEMO = 'processmemo';

    // 訂位人資訊
    const MEMBERNAME = 'membername';
    const MEMBERCELLPHONE = 'membercellphone';
    const MEMBEREMAIL = 'memberemail';
    const MEMBERNOTE = 'membernote';

    const FIELD_SOURCE = 'source';

    const CANCELREASON = 'cancelreason';
    const CANCELTIME = 'canceltime';
    const CANCELEDUSER_ID = 'canceleduser_id';

    const FIELD_CREATED_AT = 'created_at';
    const CREATEDUSER_ID = 'createduser_id';

    const UPDATED_AT = 'updated_at';
    const MODIFIEDUSER_ID = 'modifieduser_id';

    const COUPON_ID = 'coupon_id';
    const MEMBER_ID = 'member_id';
    const FIELD_MEMBERTOPUP_ID = 'membertopup_id';
    protected $fillable = [
        self::SERIALNO,
        self::STATE,
        self::SELFCOMPLETED,
        self::SELFCOMPLETEDUSER_ID,
        self::SELFCOMPLETEDTIME,
        self::STORE_ID,
        self::EXPECTSTARTTIME,
        self::EXPECTENDTIME,
        self::TOTALNUMBEROFPEOPLE,
        self::TOTALPERPERSONFEE,
        self::TOTALFAIRWAYFEE,
        self::ITEMTOTALAMOUNT,
        self::TOPUPDISCOUNTAMOUNT,
        self::COUPONDISCOUNTAMOUNT,
        self::PAIDTOPUP,
        self::TOTALAMOUNT,
        self::SETTLEDSTATE,
        self::RECEIPTISSUETYPE,
        self::PROCESSMEMO,
        self::MEMBERNAME,
        self::MEMBERCELLPHONE,
        self::MEMBEREMAIL,
        self::MEMBERNOTE,
        self::FIELD_SOURCE,
        self::CANCELREASON,
        self::CANCELTIME,
        self::CANCELEDUSER_ID,
        // self::CREATED_AT,由系統自動帶入，不允許自行設定
        self::CREATEDUSER_ID,
        // self::UPDATED_AT, 由系統自動帶入，不允許自行設定
        self::MODIFIEDUSER_ID,
        self::COUPON_ID,
        self::MEMBER_ID,
        self::FIELD_MEMBERTOPUP_ID,
        self::FIELD_TRANSACTIONTOKEN
    ];

    public function items()
    {
        return $this->hasMany(ReservationItem::class);
    }

    public function paymentlogs()
    {
        return $this->hasMany(ReservationPaymentLog::class);
    }

    public function payment()
    {
        return $this->hasOne(Payment::class, Payment::FIELD_REFER_ID)->where(Payment::FIELD_REFERTYPE, self::REFERTYPE);
    }

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function coupon()
    {
        return $this->belongsTo(Coupon::class);
    }


    function membertopup()
    {
        return $this->belongsTo(MemberTopup::class, self::FIELD_MEMBERTOPUP_ID)->withTrashed();
    }

    function createduser()
    {
        return $this->belongsTo(User::class, self::CREATEDUSER_ID);
    }

    function modifieduser()
    {
        return $this->belongsTo(User::class, self::MODIFIEDUSER_ID);
    }

    function canceleduser()
    {
        return $this->belongsTo(User::class, self::CANCELEDUSER_ID);
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     */
    public function scopeOfTodayCompleted($query)
    {

        // 抓預約時間 >= 今天且已完成的預約單
        $todayStart = date('Y-m-d 00:00:00');
        return $query->where(Reservation::STATE, Reservation::STATE_COMPLETED)
            ->where(Reservation::EXPECTSTARTTIME, '>=', $todayStart);
    }

    /**
     * 依會員儲值代碼查詢
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  string  $topupCode
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeOfTopupCode($query, $topupCode)
    {
        if (empty($topupCode)) {
            return $query;
        }

        $topupIds = MemberTopup::where(MemberTopup::FIELD_CODE, $topupCode)->pluck('id')->toArray();
        if (empty($topupIds)) {
            $topupIds = [0];
        }

        return $query->whereIn(Reservation::FIELD_MEMBERTOPUP_ID, $topupIds);
    }

    /**
     * 依優惠券代碼查詢
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  string  $couponCode
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeOfCouponCode($query, $couponCode)
    {
        if (empty($couponCode)) {
            return $query;
        }

        $couponIds = Coupon::where(Coupon::FIELD_CODE, $couponCode)->pluck('id')->toArray();
        if (empty($couponIds)) {
            $couponIds = [0];
        }

        return $query->whereIn(Reservation::COUPON_ID, $couponIds);
    }

    /**
     * 依球道分類查詢
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  int[]|integer  $fairwaytypeIds
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeOfFairwayTypeId($query, $fairwaytypeIds)
    {
        if (empty($fairwaytypeIds)) {
            return $query;
        }

        if (!is_array($fairwaytypeIds)) {
            $fairwaytypeIds = [$fairwaytypeIds];
        }

        // 找出符合的球道 > 比對
        $fairwayIds = Fairway::whereIn(Fairway::FIELD_FAIRWAYTYPE_ID, $fairwaytypeIds)->pluck('id')->toArray();
        $reservationIds = [0];
        if (!empty($fairwayIds)) {
            $reservationIds = ReservationItem::whereIn(ReservationItem::FIELD_FAIRWAY_ID, $fairwayIds)->pluck(ReservationItem::FIELD_RESERVATION_ID)->toArray();
        }
        if (empty($reservationIds)) {
            $reservationIds = [0];
        }

        return $query->whereIn('id', $reservationIds);
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     */
    public function scopeOfGeneratedAndNonExpiredQr($query)
    {

        // 抓預約時間 >= 今天且已付款的預約單
        $todayStart = date('Y-m-d 00:00:00');
        return $query->where(Reservation::FIELD_ISQRGENERATED, 1)
            ->whereIn(Reservation::STATE, [Reservation::STATE_PAID])
            ->where(Reservation::EXPECTSTARTTIME, '>=', $todayStart);
    }

    /**
     * Scope a query to only include reservations of a given serialno like.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  mixed  $serialno
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeOfSerialnoLike($query, $serialno)
    {
        if (empty($serialno)) {
            return $query;
        }

        return $query->where('serialno', 'LIKE', '%' . $serialno . '%');
    }

    /**
     * Scope a query to only include reservations of a given membername like.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  string  $membername
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeOfRenterNameLike($query, $membername)
    {
        if (empty($membername)) {
            return $query;
        }

        return $query->where('membername', 'LIKE', '%' . $membername . '%');
    }

    /**
     * Scope a query to only include reservations of a given membercellphone like.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  string  $membercellphone
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeOfRenterCellphoneLike($query, $membercellphone)
    {
        if (empty($membercellphone)) {
            return $query;
        }

        return $query->where('membercellphone', 'LIKE', '%' . $membercellphone . '%');
    }

    /**
     * Scope a query to only include reservations of a given memberemail like.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  string  $memberemail
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeOfRenterEmailLike($query, $memberemail)
    {
        if (empty($memberemail)) {
            return $query;
        }

        return $query->where(self::MEMBEREMAIL, 'LIKE', '%' . $memberemail . '%');
    }

    public function scopeOfSource(Builder $query, $source)
    {

        if (empty($source)) {
            return $query;
        }
        return $query->where(self::FIELD_SOURCE, $source);
    }

    public function scopeOfState(Builder $query, $states)
    {
        if (empty($states)) {
            return $query;
        }

        if (!is_array($states)) {
            $states = [$states];
        }

        if (in_array(self::SEARCH_STATE_IN_PROGRESS, $states)) {
            $states[] = self::STATE_PAID;
            $now = new DateTime();
            $nowStr = $now->format("Y-m-d H:i:s");
            // $now >= $expectStartTime && $now <= $expectEndTime;
            $query->where(self::STATE,  $states);
            $query->where(self::EXPECTSTARTTIME, '<=', $nowStr);
            $query->where(self::EXPECTENDTIME, '>=', $nowStr);
        } else {
            $query->whereIn(self::STATE, $states);
        }

        return $query;
    }

    /**
     * Scope a query to only include reservations of a given expectstarttime period.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  string  $startdate
     * @param  string  $enddate
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeOfExpectStartPeriod($query, $startdate, $enddate)
    {


        if ($startdate) {
            $startdate = UTCtoAppTime::parseToString($startdate);
            $query->where('expectstarttime', '>=', $startdate);
        }

        if ($enddate) {
            $enddate = $this->formatSearchEndTime($enddate);
            $query->where('expectstarttime', '<=', $enddate);
        }

        return $query;
    }

    /**
     * Scope a query to only include reservations of a given expectendtime period.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  string  $startdate
     * @param  string  $enddate
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeOfExpectEndPeriod($query, $startdate, $enddate)
    {


        if ($startdate) {
            $startdate = UTCtoAppTime::parseToString($startdate);
            $query->where('expectendtime', '>=', $startdate);
        }

        if ($enddate) {
            $enddate = $this->formatSearchEndTime($enddate);
            $query->where('expectendtime', '<=', $enddate);
        }

        return $query;
    }


    public function scopeOfCreatedAtPeriod(Builder $query, $startdate, $enddate)
    {
        if ($startdate) {
            $startdate = UTCtoAppTime::parseToString($startdate);
            $query->where(self::FIELD_CREATED_AT, '>=', $startdate);
        }

        if ($enddate) {
            $enddate = $this->formatSearchEndTime($enddate);
            $query->where(self::FIELD_CREATED_AT, '<=', $enddate);
        }
    }

    /**
     * Route notifications for the mail channel.
     *
     * @return  array<string, string>|string
     */
    public function routeNotificationForMail(Notification $notification): array|string
    {

        // 當發送 Notification 時使用
        // Return email address and name...
        return [$this->memberemail => $this->membername];
    }

    /**
     * 取得符合格式的結束日期 (查詢用)
     *
     * @param string $enddate
     * @return string
     */
    private function formatSearchEndTime($enddate)
    {

        try {
            Validator::make(['enddate' => $enddate], ['enddate' => ['required', 'date']])->validated();
            $enddate = UTCtoAppTime::parseToString($enddate);
        } catch (\Throwable $th) {
            // 若格式不同，就預設查詢今天
            $enddate = "";
        }

        // 若未指定時間，則將結束時間變成 23:59:59 才能抓到結束時間資料
        $enddateObj = new DateTime($enddate);
        $enddateTimeObj000 = clone $enddateObj;
        $enddateTimeObj000->setTime(0, 0, 0);
        if ($enddateTimeObj000 == $enddateObj) {
            $enddateObj->setTime(23, 59, 59);
            return $enddateObj->format('Y-m-d H:i:s');
        }
        return $enddate;
    }
}
