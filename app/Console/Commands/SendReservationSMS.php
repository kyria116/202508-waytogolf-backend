<?php

namespace App\Console\Commands;

use App\Models\Reservation;
use App\Notifications\ReservationQRCodeSMS;
use Illuminate\Console\Command;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Notification;

class SendReservationSMS extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reservation:send-qrcode-url-sms 
                            {id? : 指定預約單 ID（選填）}
                            {--force : 是否強制發送簡訊}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '傳送 QRCode URL 簡訊給消費者';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // 取得 ID 和 force 參數
        $id = $this->argument('id');
        $force = $this->option('force');

        // 如果指定了 ID，則只查詢該 ID 的預約單；否則查詢所有完成的預約單
        $query = $id
            ? Reservation::where('id', $id)
            : Reservation::ofGeneratedAndNonExpiredQr();

        $reservations = $query->get();

        if ($reservations->isEmpty()) {
            $this->info('沒有找到符合條件的預約單。');
            return;
        }

        foreach ($reservations as $reservation) {
            $basicMessage = date('Y-m-d H:i:s') . ' 預約單：' . $reservation->id;

            // 如果沒有 --force 且已經發送過簡訊，則跳過
            if (!$force) {
                $exist = DatabaseNotification::where('notifiable_id', $reservation->id)
                    ->where('type', ReservationQRCodeSMS::class)
                    ->first();

                if ($exist) {
                    $this->info($basicMessage . ' 已經發過，故略過。');
                    continue;
                }
            }

            // 發送簡訊
            Notification::send($reservation, new ReservationQRCodeSMS($reservation));
            $this->info("已發送預約單：" . $reservation->serialno . " 的簡訊。");
        }
    }
}
