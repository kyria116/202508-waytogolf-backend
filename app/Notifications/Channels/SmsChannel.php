<?php

namespace App\Notifications\Channels;

use App\Models\User;
use Illuminate\Notifications\Channels\MailChannel;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

class SmsChannel extends MailChannel
{
    /**
     * Send the given notification.
     *
     * @param  mixed  $notifiable
     * @param  \Illuminate\Notifications\Notification  $notification
     * @return void
     */
    public function send($notifiable, Notification $notification)
    {
        $reservation = $notifiable;
        try {
            return $notification->toSms($reservation, $notifiable);
        } catch (\Throwable $th) {
            Log::error($th);
            // 20230731 目前無使用此功能故先註解
            // line notify 失敗 就用 Email 寄 
            // if ($user->email) {
            //     Log::info("因為寄送 Line 通知失敗，改寄通知信至 " . $user->email);
            //     return parent::send($user, $notification);
            // }
        }

        // Send notification to the $notifiable instance...
    }
}
