<?php

namespace App\Http\Requests;

use App\Models\FairwayType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFairwayTypeRequest extends StoreFairwayTypeRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = parent::rules();
        $rules[FairwayType::FIELD_NAME] = [
            'required',
            Rule::unique(FairwayType::TABLE_NAME)->ignore($this->fairway_type->id)
        ];
        return $rules;
    }
}
