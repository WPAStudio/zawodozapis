<?php

namespace App\Mail;

use App\Models\WaitlistEntry;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class WaitlistMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public const SUBJECTS = [
        'joined' => 'Zawodozapis – jesteś na liście rezerwowej',
        'offered' => 'Zawodozapis – zwolniło się miejsce! Potwierdź zgłoszenie',
        'expired' => 'Zawodozapis – oferta miejsca wygasła',
    ];

    public function __construct(public int $entryId, public string $kind) {}

    public function build(): static
    {
        $entry = WaitlistEntry::with(['event', 'competition'])->findOrFail($this->entryId);

        return $this->subject(self::SUBJECTS[$this->kind] ?? self::SUBJECTS['joined'])
            ->view('emails.waitlist', ['entry' => $entry, 'kind' => $this->kind, 'link' => $entry->signedUrl()]);
    }
}
