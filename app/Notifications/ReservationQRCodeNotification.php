<?php

namespace App\Notifications;

use App\Models\Reservation;
use App\Services\QRLockService;
use App\Services\ReservationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class ReservationQRCodeNotification extends Notification
{
    use Queueable;

    /**
     * notification 存到 table notifications 需要紀錄 資料的類型 以利分辨是哪種通知
     */
    const DATABASE_TYPE = 'reservation-qrcode';

    private $reservation = null;
    /**
     * Create a new notification instance.
     */
    public function __construct(Reservation $reservation)
    {
        $this->reservation = $reservation;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {

        $this->reservation->items->map(function ($item) {
            $item->qrlockqrcodeNotBase64 = QRLockService::getQRCodeData($item->qrlockqrcode);
            return $item;
        });

        $message = (new MailMessage);
        return $message
            ->subject("預約單 " . $this->reservation->serialno . " 付款成功，球盒機 QRCode 通知")
            ->markdown(
                'mail.reservation.qrcode',
                [
                    'reservation' => $this->reservation,
                    'items' => $this->reservation->items,
                    'store' => $this->reservation->store,
                    'url' => ReservationService::getFrontPageUrlPath($this->reservation),
                ]
            );
    }
    /**
     * Get the notification's database type.
     *
     * @return string
     */
    public function databaseType(object $notifiable): string
    {
        return  self::DATABASE_TYPE;
    }
    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return [];
    }
}
