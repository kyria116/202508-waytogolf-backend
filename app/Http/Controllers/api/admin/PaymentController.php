<?php

namespace App\Http\Controllers\api\admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Reservation;
use App\Services\ECPay\Receipt\B2CReceiptService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{


    public function showByReservation(Request $request, Reservation $reservation){

        $data = $reservation->payment;
        return response()->json($data);
    }

    /**
     * 開預約單發票
     *
     * @param Request $request
     * @param Reservation $reservation
     * @return void
     */
    public function issueReceiptByReservation(Request $request, Reservation $reservation)
    {

        $b2cReceiptService = new B2CReceiptService();
        $data = $b2cReceiptService->issue($reservation->payment);
        return response()->json($data);
    }
}
