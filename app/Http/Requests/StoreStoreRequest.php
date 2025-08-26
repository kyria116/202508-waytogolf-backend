<?php

namespace App\Http\Requests;

use App\Models\Store;
use Illuminate\Foundation\Http\FormRequest;

class StoreStoreRequest extends FormRequest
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
            Store::FIELD_NAME => 'required|string|max:50',
            Store::FIELD_TAXIDNUMBER => 'nullable|string|max:10',
            Store::FIELD_EMAIL => 'nullable|email',
            Store::FIELD_CONTACT => 'nullable|string|max:255',
            Store::FIELD_CONTACTTEL => 'required|string',
            Store::FIELD_ADDRESS => 'required|string|max:255',
            Store::FIELD_RENTINTERVALHOURS => ['numeric', 'required', 
            function ($attribute, $value, $fail) {
                if (is_numeric($value) && !empty(fmod($value,0.25))) {
                    // 租借的時間最短可能為 15 分鐘，為 0.25 小時
                    $fail(':Attribute 必須為 0.25 的倍數');
                }
            }
        ],
            Store::FIELD_RENTMINHOURS => 'required|numeric|min:0.1|max:24',
            Store::FIELD_RENTMAXHOURS => 'required|numeric|min:0.1|max:24|gte:rentminhours',
            Store::FIELD_WEEKDAYSTARTTIME => 'required|date_format:H:i:00',
            Store::FIELD_WEEKDAYENDTIME => 'required|date_format:H:i:00',
            Store::FIELD_HOLIDAYSTARTTIME => 'required|date_format:H:i:00',
            Store::FIELD_HOLIDAYENDTIME => 'required|date_format:H:i:00',
            Store::FIELD_OPENTIMEDESC => 'required|string',
            Store::FIELD_USAGEPOLICY => 'nullable|string',
            Store::FIELD_LINELINK => 'nullable|string|max:255',
            Store::FIELD_FACEBOOKLINK => 'nullable|string|max:255',
            Store::FIELD_INSTAGRAMLINK => 'nullable|string|max:255',
            Store::FIELD_YOUTUBELINK => 'nullable|string|max:255',
            
        ];
    }
}
