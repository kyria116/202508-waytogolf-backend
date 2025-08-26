<?php

namespace App\Http\Requests;

use App\Models\Member;
use App\Rules\Cellphone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMemberRequest extends MemberRequest
{

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {

        $rules = parent::rules();
        $rules[Member::FIELD_CELLPHONE] = [
            'required',
            'string',
            new Cellphone,
            Rule::unique(Member::TABLE_NAME)->ignore($this->member->id)
        ];
        $rules[Member::FIELD_EMAIL] = [
            'nullable',
            'email',
            Rule::unique(Member::TABLE_NAME)->ignore($this->member->id)
        ];
        return $rules;
    }
}
