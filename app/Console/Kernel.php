<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command('receipt:issue')->everyMinute();
            // ->appendOutputTo(storage_path('logs/receipt-issue.log'));

        // 因為產生 QRCode 放在付款後的動作裡，所以這裡不用指令處理
        // $schedule->command('reservation:create-qrlock-data')->everyMinute();
            // ->appendOutputTo(storage_path('logs/reservation-create-qrlock-data.log'));
        $schedule->command('reservation:complete-paid-expired')->dailyAt('01:00');
        $schedule->command('reservation:send-qrcode-email')->everyTwoMinutes();
        $schedule->command('reservation:send-qrcode-url-sms')->everyTwoMinutes();
        // 每分鐘 去看超過 15 分鐘沒有付款就自動清空，付款失敗
        $schedule->command('reservation:cancel-not-paid 15')->everyMinute();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
