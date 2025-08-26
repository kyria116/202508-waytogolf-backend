<?php

namespace App\Http\Requests;

use App\Models\MemberTopupPlan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MemberTopupPlanRequest extends FormRequest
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
        return [
            MemberTopupPlan::FIELD_NAME => [
                'required',
                'string',
                Rule::unique(MemberTopupPlan::class),
            ],
            MemberTopupPlan::FIELD_DESCRIPTION => ['required', 'string'],
            MemberTopupPlan::FIELD_AMOUNT => ['required', 'integer'],
            MemberTopupPlan::FIELD_DISCOUNT => ['required','numeric','max:1','min:0.1'],
            self::FIELD_FAIRWAYTYPES => ['array', 'required'],
            self::FIELD_FAIRWAYTYPES . '*.' . self::FIELD_FAIRWAYTYPE_ID => ['integer', 'required']
        ];
    }
}
