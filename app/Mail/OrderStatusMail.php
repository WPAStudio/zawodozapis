<?php

namespace App\Mail;

use App\Models\RegistrationOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

class OrderStatusMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public int $orderId, public string $kind)
    {
    }

    public function build(): static
    {
        $order = RegistrationOrder::with(['event', 'registrations.entries.competition'])->findOrFail($this->orderId);
        return $this->subject($this->kind === 'confirmed'
            ? 'Zawodozapis – potwierdzenie zgłoszenia i wpłaty'
            : 'Zawodozapis – przyjęliśmy Twoje zgłoszenie')
            ->view('emails.order-status', [
                'order' => $order,
                'kind' => $this->kind,
                'link' => URL::temporarySignedRoute('orders.show', now()->addDays(90), ['order' => $order->public_id]),
            ]);
    }
}
