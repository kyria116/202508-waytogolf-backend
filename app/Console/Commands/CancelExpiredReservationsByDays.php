<?php

namespace App\Console\Commands;

use App\Services\ReservationService;
use Illuminate\Console\Command;

class CancelExpiredReservationsByDays extends Command
{

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reservation:cancel-expired {days}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'cancel expired reservations expectstarttime less than specify days';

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
        $days = $this->argument('days');
        $this->reservationService->cancelNewExpired($days);
        return Command::SUCCESS;
    }
}
