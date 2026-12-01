<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Notifications\Notification;

class NewBookingNotification extends Notification
{
    public function __construct(public Booking $booking) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $this->booking->loadMissing(['shop', 'user']);

        return [
            'booking_id' => $this->booking->id,
            'code' => $this->booking->code,
            'customer' => $this->booking->user->name,
            'shop' => $this->booking->shop->name,
            'date' => $this->booking->date->locale('id')->translatedFormat('j M'),
            'time' => $this->booking->time,
            'total' => $this->booking->total,
            'payment_method' => $this->booking->paymentLabel(),
        ];
    }
}
