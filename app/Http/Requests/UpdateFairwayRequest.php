<?php

namespace App\Http\Requests;

use App\Models\Fairway;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFairwayRequest extends FairwayRequest
{


    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {

        $rules = parent::rules();
        $rules[Fairway::FIELD_NUMBER] = [
            'required',
            Rule::unique(Fairway::class)->ignore($this->fairway->id)
        ];
        return $rules;
    }
}
