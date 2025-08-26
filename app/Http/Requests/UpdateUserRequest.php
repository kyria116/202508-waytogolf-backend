<?php

namespace App\Http\Requests;

use App\Rules\Cellphone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        return [
            'account' => ['nullable', Rule::unique('users')->ignore($this->user->id)], // 不可以被其他人使用
            'email' => [
                'nullable', 
                'email',
                Rule::unique('users')->ignore($this->user->id)
        ], // 不可以被其他人使用
            'name' => 'required'
        ];
    }

    // 欄位中文名稱定義在 lang/zh_TW/validation.php
}
