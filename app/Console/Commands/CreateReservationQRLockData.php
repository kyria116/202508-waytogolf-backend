<?php

namespace App\Console\Commands;

use App\Models\Reservation;
use App\Services\MemberTopupService;
use App\Services\PaymentService;
use App\Services\ReservationService;
use Illuminate\Console\Command;

class CreateReservationQRLockData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reservation:create-qrlock-data {reservation_id}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '產生預約單的 QRLock 單號與密碼';

    /**
     * Execute the console command.
     */
    public function handle()
    {

        $id = $this->argument('reservation_id');
        $reservation = Reservation::find($id);

        if(empty($reservation)){
            echo "找不到預約單";
            return false;
        }
        $paymentService = new PaymentService();
        $reservationService = new ReservationService((new MemberTopupService($paymentService)), $paymentService);
        $reservationService->setQRLockData($reservation);
        return true;

    }
}
