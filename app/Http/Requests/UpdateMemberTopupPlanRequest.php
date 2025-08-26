<?php

namespace App\Http\Requests;

use App\Models\MemberTopupPlan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMemberTopupPlanRequest extends MemberTopupPlanRequest
{


    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = parent::rules();
        $rules[MemberTopupPlan::FIELD_NAME] = [
            'required',
            Rule::unique(MemberTopupPlan::TABLE_NAME)->ignore($this->member_topup_plan->id)
        ];
        return $rules;
    }
}
