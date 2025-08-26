<?php

namespace App\Http\Requests;

use App\Models\Coupon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCouponRequest extends CouponRequest
{

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = parent::rules();
        $rules[Coupon::FIELD_CODE] = [
            'required',
            'string',
            Rule::unique(Coupon::TABLE_NAME)->ignore($this->coupon->id)
        ];
        return $rules;
    }
}
