<?php

namespace App\Notifications;

use App\Channels\PushNotificationChannel;
use App\Channels\SMSChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

class NewOrder extends Notification implements ShouldQueue
{
    use Queueable;
    private $requester;

    /**
     * Create a new notification instance.
     *
     * @param $requester
     */
    public function __construct($orderData)
    {
        //
        $this->orderData = $orderData;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        return [PushNotificationChannel::class, SMSChannel::class];
    }

    /**
     * Get the mail representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return \Illuminate\Notifications\Messages\MailMessage
     */
    public function toMail($notifiable)
    {
        return (new MailMessage)
                    ->line('The introduction to the notification.')
                    ->action('Notification Action', url('/'))
                    ->line('Thank you for using our application!');
    }

    /**
     * Get the array representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function toArray($notifiable)
    {
        return [
            //
        ];
    }

    /**
     * Get the SMS representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function toSMS($notifiable)
    {
        $clientPhone = $this->orderData->client_phone ? $this->orderData->client_phone : 'N/A';
        $clientName = $this->orderData->client_name ? $this->orderData->client_name : 'N/A';

        return [
            "phone" => $notifiable->phone,
            "message" => "A new order ".$oderData->order. "created. Client: " . $clientName
        ];
    }

    /**
     * Get the PUSH notification representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function toPushNotification($notifiable)

    {
        return [
            "token" => $notifiable->device_token,
            "title" => "New order created",
            "body" => "A new order is created requiring your attention."
        ];
    }


}
