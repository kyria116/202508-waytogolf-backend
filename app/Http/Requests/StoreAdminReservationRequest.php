<?php

namespace App\Http\Requests;

use App\Models\Payment;
use App\Models\Reservation;
use App\Rules\Cellphone;
use App\Services\ReservationService;
use App\Services\UTCtoAppTime;
use Exception;
use DateTime;
use Illuminate\Foundation\Http\FormRequest;

class StoreAdminReservationRequest extends StoreReservationRequest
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
        $rules = parent::rules();

        $rules[Reservation::MEMBERNAME] = 'string|nullable'; // 允許為空

        return $rules;
    }

}
