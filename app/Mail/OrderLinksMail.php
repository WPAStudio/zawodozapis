<?php

namespace App\Mail;

use App\Models\RegistrationOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

class OrderLinksMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** @param list<int> $orderIds */
    public function __construct(public array $orderIds) {}

    public function build(): static
    {
        $orders = RegistrationOrder::with('event')->whereIn('id', $this->orderIds)->whereNull('anonymized_at')->latest()->get()
            ->map(fn ($order) => ['order' => $order, 'link' => URL::temporarySignedRoute('orders.show', now()->addDays(90), ['order' => $order->public_id])]);

        return $this->subject('Zawodozapis – linki do Twoich zgłoszeń')->view('emails.order-links', ['orders' => $orders]);
    }
}
