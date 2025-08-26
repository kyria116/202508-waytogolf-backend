<?php

namespace App\Http\Requests;

use App\Models\Member;
use App\Rules\Cellphone;
use Illuminate\Foundation\Http\FormRequest;

class MemberRequest extends FormRequest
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
            Member::FIELD_CELLPHONE => ['required', 'string', 'unique:members', new Cellphone],
            Member::FIELD_NAME => ['required', 'string'],
            Member::FIELD_EMAIL => ['nullable', 'email', 'unique:members'],
        ];
    }
}
