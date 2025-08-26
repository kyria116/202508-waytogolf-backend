<?php

namespace App\Http\Requests;

use App\Models\FairwayType;
use Illuminate\Foundation\Http\FormRequest;

class StoreFairwayTypeRequest extends FormRequest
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
            FairwayType::FIELD_NAME => ['string', 'required', 'unique:' . FairwayType::TABLE_NAME],
            FairwayType::FIELD_DESCRIPTION => ['string', 'nullable'],
            FairwayType::FIELD_USAGEPOLICY => ['string', 'nullable'],
            FairwayType::FIELD_PRICE => ['integer', 'required'],
            FairwayType::FIELD_ONLINERESERVEENABLED => ['bool', 'required'],
            FairwayType::FIELD_FREEPERPERSONFEENUMBEROFPEOPLE => ['integer', 'required'],
            FairwayType::FIELD_SUGGESTEDPEOPLE => ['integer', 'required'],
            FairwayType::FIELD_PERPERSONFEE => ['integer', 'required'],
            FairwayType::FIELD_GIFTEDBALLS => ['integer', 'required', function ($attribute, $value, $fail) {
                if (is_integer($value) && $value % 4 !== 0) {
                    // 租借的時間最短可能為 15 分鐘，為 0.25 小時，所以球盒數必須為四的倍數
                    $fail(':Attribute 必須為 4 的倍數，因為購買時數單位是以 0.25 小時為最基礎單位');
                }
            }],
        ];
    }
}
