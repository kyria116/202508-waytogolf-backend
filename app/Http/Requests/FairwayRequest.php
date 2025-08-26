<?php

namespace App\Http\Requests;

use App\Models\Fairway;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FairwayRequest extends FormRequest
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
            Fairway::FIELD_FAIRWAYTYPE_ID => ['required', 'exists:App\Models\FairwayType,id'],
            Fairway::FIELD_FLOOR_ID => ['integer', 'required', 'exists:App\Models\Floor,id'],
            Fairway::FIELD_NUMBER => [
                'required',
                'integer',
                Rule::unique(Fairway::class)
            ],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function attributes()

    {
        $res = parent::attributes();
        $res[Fairway::FIELD_NUMBER] = '編號';
        return $res;
    }
}
