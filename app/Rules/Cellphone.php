<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\InvokableRule;

class Cellphone implements InvokableRule
{
    const RULE_PATTERN='/^09[0-9]{8}$/';
    /**
     * Run the validation rule.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @param  \Closure(string): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     * @return void
     */
    public function __invoke($attribute, $value, $fail)
    {
        if(!preg_match(self::RULE_PATTERN, $value)){
            $fail(':attribute 格式錯誤');
        }
    }
}
