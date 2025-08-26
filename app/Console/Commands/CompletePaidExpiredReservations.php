<?php

namespace App\Console\Commands;

use App\Services\MemberTopupService;
use App\Services\PaymentService;
use App\Services\ReservationService;
use Illuminate\Console\Command;

class CompletePaidExpiredReservations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reservation:complete-paid-expired';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'completed paid expired reservations';


    /**
     * Execute the console command.
     */
    public function handle()
    {
        $paymentService = new PaymentService();
        $reservationService = new ReservationService((new MemberTopupService($paymentService)), $paymentService);
        $reservationService->completePaidExpireds();
    }
}
