<?php

namespace App\Http\Requests;

use App\Models\Coupon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CouponRequest extends FormRequest
{
    const FIELD_FAIRWAYTYPES = 'fairwaytypes';
    const FIELD_FAIRWAYTYPE_ID = 'fairwaytype_id';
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
        $types = array_keys(Coupon::TYPES);
        return [
            Coupon::FIELD_CODE => ['string', 'required', 'unique:coupons'], // 先簡單限制 code 有無重複就好，之後再看需求調整
            Coupon::FIELD_TYPE => ['string', 'required', Rule::in($types)],
            Coupon::FIELD_DISCOUNTRATE => ['nullable','numeric','max:1','min:0.1', 'required_if:' . Coupon::FIELD_TYPE . ',' . Coupon::TYPE_DISCOUNT],
            Coupon::FIELD_DISCOUNTAMOUNT => ['integer', 'nullable', 'required_if:' . Coupon::FIELD_TYPE . ',' . Coupon::TYPE_PRICE_OFF],
            Coupon::FIELD_DISCOUNTHOURS => ['integer', 'nullable', 'required_if:' . Coupon::FIELD_TYPE . ',' . Coupon::TYPE_HOURS_OFF],
            Coupon::FIELD_USAGELIMIT => ['integer', 'nullable'],
            // 有日期限制
            Coupon::FIELD_STARTDATE => ['integer', 'nullable', 'required_if:' . Coupon::FIELD_ISPERMANENT . ',null'],
            Coupon::FIELD_ENDDATE => ['integer', 'nullable', 'required_if:' . Coupon::FIELD_ISPERMANENT . ',null'],
            // 是否用久有效
            Coupon::FIELD_ISPERMANENT => ['bool', 'nullable'],
            Coupon::FIELD_ISPHONEBOUND => ['bool', 'nullable'],
            Coupon::FIELD_DESCRIPTION => ['string', 'nullable'],
            self::FIELD_FAIRWAYTYPES => ['array', 'required'],
            self::FIELD_FAIRWAYTYPES . '*.' . self::FIELD_FAIRWAYTYPE_ID => ['integer', 'required']
        ];

        // "type":"discount", // 可以是 free, discount, hours_off, price_off
        // "discountrate":0.9,  // type = discount 才需要填
        // "discountamount":null, // type = price_off 才需要填
        // "discounthours":null, // type = hour_off 才需要填
        // "usagelimit":null, // 使用上限，null 為無限次
        // "ispermanent":1, // 是否永久有效
        // "startdate":null, //生效開始日期
        // "enddate":null, // 生效結束日期
        // "isphonebound":0, // 是否綁定手機
    }
}
