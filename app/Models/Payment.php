<?php

namespace App\Models;

use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    const PAYMENTMETHOD_CASH = 'cash';
    const PAYMENTMETHOD_CREDITCARD = 'creditcard';
    const PAYMENTMETHOD_OTHER = 'other';

    const PAYMENTMETHOD_CHTNAME = [
        self::PAYMENTMETHOD_CASH => '現金',
        self::PAYMENTMETHOD_CREDITCARD => '信用卡',
        self::PAYMENTMETHOD_OTHER => '其他',
    ];

    const PAYMENTSTATUS_UNPAID = 'unpaid';
    const PAYMENTSTATUS_PAID = 'paid';
    const PAYMENTSTATUS_FAILED = 'failed';

    const REFUNDSTATUS_NOT_REFUNED = 'not_refunded';
    const REFUNDSTATUS_REFUNED = 'refunded';
    const REFUNDSTATUS_REFUNED_FAILED = 'refund_failed';

    // 發票開立類型

    const RECEIPT_ISSUE_TYPE_NOT_ISSUE = 'not_issue';
    const RECEIPT_ISSUE_TYPE_MEMBER = 'member';
    const RECEIPT_ISSUE_TYPE_MOBILE_CARRIER_NUM = 'mobile_carrier_num';
    const RECEIPT_ISSUE_TYPE_COMPANY_INVOICE = 'company_invoice';

    // const FIELD_MEMBERTOPUP_ID = 'membertopup_id';

    // 發票狀態

    const RECEIPTSTATUS_PENDING = 'pending';
    const RECEIPTSTATUS_ISSUED = 'issued';
    const RECEIPTSTATUS_ISSUED_FAILED = 'issue_failed';
    const RECEIPTSTATUS_INVALIDED = 'invalided';
    const RECEIPTSTATUS_INVALID_FAILED = 'invalid_failed';

    const FIELD_PAYMENTMETHOD = 'paymentmethod';
    const FIELD_REFERTYPE = 'refertype';
    const FIELD_REFERNO = 'referno';
    const FIELD_REFER_ID = 'refer_id';

    const FIELD_AMOUNT = 'amount';
    // const FIELD_DISCOUNTAMOUNT = 'discountamount';

    // paidtopup 用來設定當初使用的儲值金額，原本要用來還原儲值時使用，
    // 但是 reservation 已經有存儲值，所以這邊可以不用填，且付款單是針對該付款方式做詳細紀錄而非當成 reservation
    // const FIELD_PAIDTOPUP = 'paidtopup'; 
    // const FIELD_PAIDAMOUNT = 'paidamount';

    // 付款人資料
    const FIELD_PAYERNAME = 'payername';
    const FIELD_PAYERCELLPHONE = 'payercellphone';
    const FIELD_PAYEREMAIL = 'payeremail';

    // 付款
    const FIELD_PAYMENTDATE = 'paymentdate';
    const FIELD_PAIDREFNO = 'paymentrefno'; // 綠界付款訂單編號
    const FIELD_PAYMENTSTATUS = 'paymentstatus';
    const FIELD_PAIDFAILREASON = 'paidfailreason';

    // 退款
    const FIELD_REFUNDSTATUS = 'refundstatus';
    const FIELD_REFUNDDATE = 'refunddate';
    const FIELD_REFUNDFAILREASON = 'refundfailreason';

    // 發票
    const FIELD_RECEIPTSTATUS = 'receiptstatus';
    const FIELD_RECEIPTISSUEFAILREASON = 'receiptissuefailreason';
    const FIELD_RECEIPTCANCELFAILREASON = 'receiptcanceledfailreason';
    const FIELD_RECEIPTISSUETYPE = 'receiptissuetype';
    const FIELD_RECEIPTNUMBER = 'receiptnumber';
    const FIELD_RECEIPTRANDOMNUMBER = 'receiptrandomnumber';
    const FIELD_RECEIPTDATE = 'receiptdate';
    const FIELD_RECEIPTCUSTOMERNAME = 'receiptcustomername';
    const FIELD_RECEIPTCUSTOMERPHONE = 'receiptcustomercellphone';
    const FIELD_RECEIPTCUSTOMEREMAIL = 'receiptcustomeremail';
    const FIELD_RECEIPTCUSTOMERTAXID = 'receiptcustomertaxid';
    const FIELD_RECEIPTCUSTOMERADDRESS = 'receiptcustomeraddress';
    const FIELD_RECEIPTMEMBERCARRIER = 'receiptmembercarrier';
    const FIELD_RECEIPTMOBILECARRIER = 'receiptmobilecarrier';

    // 作廢發票
    const FIELD_RECEIPTCANCELEDTIME = 'receiptcanceledtime';
    const FIELD_RECEIPTCANCELEDREASON = 'receiptcanceledreason';

    const FIELD_CREATED_AT = 'created_at';

    // request consts
    const REQUEST_FIELD_RECEIPTISSUETYPE = "payment.receiptissuetype";
    const REQUEST_FIELD_RECEIPTCUSTOMERNAME = "payment.receiptcustomername";
    const REQUEST_FIELD_RECEIPTCUSTOMERTAXID = "payment.receiptcustomertaxid";
    const REQUEST_FIELD_RECEIPTCUSTOMERADDRESS = "payment.receiptcustomeraddress";
    const REQUEST_FIELD_RECEIPTMEMBERCARRIER = "payment.receiptmembercarrier";
    const REQUEST_FIELD_RECEIPTMOBILECARRIER = "payment.receiptmobilecarrier";

    protected $fillable = [
        self::FIELD_PAYMENTMETHOD,
        self::FIELD_PAYMENTSTATUS,
        self::FIELD_PAYERNAME,
        self::FIELD_PAYERCELLPHONE,
        self::FIELD_PAYEREMAIL,
        self::FIELD_REFERTYPE,
        self::FIELD_REFERNO,
        self::FIELD_REFER_ID,
        // self::FIELD_MEMBERTOPUP_ID,
        self::FIELD_RECEIPTISSUETYPE,
        self::FIELD_AMOUNT,
        // self::FIELD_PAIDAMOUNT,
        // self::FIELD_DISCOUNTAMOUNT,
        // self::FIELD_PAIDTOPUP,
        self::FIELD_PAYMENTDATE,
        self::FIELD_REFUNDDATE,
        self::FIELD_RECEIPTNUMBER,
        self::FIELD_RECEIPTDATE,
        self::FIELD_RECEIPTRANDOMNUMBER,
        self::FIELD_RECEIPTCUSTOMERNAME,
        self::FIELD_RECEIPTCUSTOMERTAXID,
        self::FIELD_RECEIPTCUSTOMERADDRESS,
        self::FIELD_RECEIPTCUSTOMEREMAIL,
        self::FIELD_RECEIPTCUSTOMERPHONE,
        self::FIELD_RECEIPTMEMBERCARRIER,
        self::FIELD_RECEIPTMOBILECARRIER,
    ];

    public function items()
    {
        return $this->hasMany(PaymentItem::class);
    }

    // public function membertopup()
    // {
    //     return $this->belongsTo(MemberTopup::class, self::FIELD_MEMBERTOPUP_ID);
    // }

    public function scopeReservation(Builder $query, $reservationId)
    {
        $query->where(Payment::FIELD_REFERTYPE, Reservation::REFERTYPE)
            ->where(Payment::FIELD_REFER_ID, $reservationId);
    }

    public function scopeOfReferType(Builder $query, $refertype)
    {
        $query->where(Payment::FIELD_REFERTYPE, $refertype);
    }

    public function scopeOfReceiptNumberLike(Builder $query, $receiptnumber)
    {
        $query->where(Payment::FIELD_RECEIPTNUMBER, 'like', "%$receiptnumber%");
    }

    public function scopeTopup(Builder $query, $membertopupId)
    {
        $query->where(Payment::FIELD_REFERTYPE, MemberTopup::REFERTYPE)
            ->where(Payment::FIELD_REFER_ID, $membertopupId);
    }

    public function scopePaymentMethod(Builder $query, $paymentMethod)
    {
        $query->where(Payment::FIELD_PAYMENTMETHOD, $paymentMethod);
    }
}
