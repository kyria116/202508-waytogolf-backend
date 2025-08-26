<?php

namespace App\Http\Requests;

use App\Models\Reservation;
use App\Rules\Cellphone;

class UpdateReservationRequest extends StoreReservationRequest
{

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        switch ($this->reservation->state) {
            case Reservation::STATE_NEW:
                $rules = parent::rules();
                break;
            default:
                $rules = [
                    Reservation::MEMBERNAME => 'string|required',
                    Reservation::MEMBEREMAIL => 'string|nullable',
                    Reservation::MEMBERCELLPHONE => 'string|required',
                    Reservation::PROCESSMEMO => 'string|nullable',
                ];
                break;
        }

        return $rules;
    }
}
