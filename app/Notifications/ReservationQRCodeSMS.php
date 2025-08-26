<?php

namespace App\Notifications;

use App\Notifications\Channels\SmsChannel;
use App\Services\ReservationService;
use App\Services\SMS\Cresclab\SmsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

class ReservationQRCodeSMS extends Notification
{
    use Queueable;

    private $smsId = null;
    /**
     * Create a new notification instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return [SmsChannel::class, 'database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->line('The introduction to the notification.')
            ->action('Notification Action', url('/'))
            ->line('Thank you for using our application!');
    }

    public function toSms($reservation)
    {
        // reservation sms send
        // 產生短網址，用來簡訊用

        $url = ReservationService::getFrontPageUrlPath($reservation);
        $smsService = new SmsService();
        $smsId = $smsService->pushReserveSuccessSms($reservation->membercellphone, $url);
        Log::info('smsId: ' . $smsId);
        if (!empty($smsId)) {
            ReservationService::setSmsId($reservation, $smsId);
        }
        return $smsId;
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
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
