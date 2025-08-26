<?php

namespace App\Console\Commands;

use App\Services\ReservationService;
use Illuminate\Console\Command;

class CancelNotPaidReservationsByMinutes extends Command
{

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reservation:cancel-not-paid {minutes}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'cancel not paid reservations expectstarttime less than specify minutes';

    protected $reservationService = null;

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct(ReservationService $reservationService)
    {
        parent::__construct();
        
        $this->reservationService = $reservationService;
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $minutes = $this->argument('minutes')??30;
        $this->reservationService->cancelNotPaidByMinutes($minutes);
        return Command::SUCCESS;
    }
}
