<?php

namespace App\Http\Requests;

use App\Models\MemberTopup;
use App\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTopupRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            "membertopupplan_id" => ['required'],
            MemberTopup::FIELD_CODE => ['required'], // 判斷代碼重複的事由共用函數處理，因為同一個方案代碼可以重複儲值
            "payment" => ['required', 'array'],
            // 發票開立方式：會員載具、手機載具、公司發票
            Payment::REQUEST_FIELD_RECEIPTISSUETYPE => ['required'],
            // 發票客戶名稱(若 issuetype 是 company 才需要填)
            Payment::REQUEST_FIELD_RECEIPTCUSTOMERNAME => 'required_if:payment.receiptissuetype,' . Payment::RECEIPT_ISSUE_TYPE_COMPANY_INVOICE,
            Payment::REQUEST_FIELD_RECEIPTCUSTOMERTAXID => 'required_if:payment.receiptissuetype,' . Payment::RECEIPT_ISSUE_TYPE_COMPANY_INVOICE,
            Payment::REQUEST_FIELD_RECEIPTCUSTOMERADDRESS => 'required_if:payment.receiptissuetype,' . Payment::RECEIPT_ISSUE_TYPE_COMPANY_INVOICE,
            // 會員載具
            Payment::REQUEST_FIELD_RECEIPTMEMBERCARRIER => 'nullable',
            // 手機載具
            Payment::REQUEST_FIELD_RECEIPTMOBILECARRIER => 'nullable',
        ];
    }

    public function attributes()
    {
        return [
            MemberTopup::FIELD_CODE => '儲值代碼'
        ];
    }
}
