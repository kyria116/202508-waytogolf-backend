<?php

namespace App\Console\Commands;

use App\Models\Reservation;
use App\Notifications\ReservationQRCodeNotification;
use Illuminate\Console\Command;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class SendReservationQRCodeEmail extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reservation:send-qrcode-email';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '寄送球盒機 QRCode 給消費者';

    /**
     * Execute the console command.
     */
    public function handle()
    {

        $reservations = Reservation::ofGeneratedAndNonExpiredQr()->get();

        foreach ($reservations as $reservation) {

            if (empty($reservation->memberemail)) {
                // 如果沒有 email，就不寄了
                echo "reservation: " . $reservation->serialno . " 沒有 email，故略過。\n";
                continue;
            }

            // 已寄過了，就不要再寄了
            $exist = DatabaseNotification::where('notifiable_id', $reservation->id)
                ->where('type', ReservationQRCodeNotification::DATABASE_TYPE)->first();
            $basicMessage = date('Y-m-d H:i:s') . ' 預約單：' . $reservation->id;
            if ($exist) {
                // 測試用才需要印訊息，故先註解掉 
                echo $basicMessage . " 已經寄過，故略過。\n";
                continue;
            }

            try {
                Notification::send($reservation, new ReservationQRCodeNotification($reservation));
                echo "send reservation: " . $reservation->serialno . " email. \n";
            } catch (\Throwable $th) {
                Log::info($th->getMessage(), [
                    'reservation_id' => $reservation->id,
                    'serialno' => $reservation->serialno,
                ]);
                Log::error($th->getMessage(), $th->getTrace());
                echo "send reservation: " . $reservation->serialno . " email error: " . $th->getMessage() . "\n";
            }
        }
    }
}
