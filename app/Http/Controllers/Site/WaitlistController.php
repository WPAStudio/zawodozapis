<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Mail\OrderStatusMail;
use App\Models\Competition;
use App\Models\Event;
use App\Models\WaitlistEntry;
use App\Services\LegalDocumentService;
use App\Services\RegistrationFormService;
use App\Services\RegistrationService;
use App\Services\WaitlistService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class WaitlistController extends Controller
{
    public function store(Request $request, Event $event, Competition $competition, WaitlistService $waitlist): RedirectResponse
    {
        abort_unless($event->status === 'published' && $competition->event_id === $event->id, 404);
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'club_name' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'accept_privacy' => ['nullable', 'in:1'],
        ]);
        $entry = $waitlist->join($competition, $data, $request->ip());

        return redirect($entry->signedUrl())->with('success', 'Zapisano na listę rezerwową. Potwierdzenie i link do tej strony wysłaliśmy e-mailem.');
    }

    public function show(WaitlistEntry $entry, RegistrationFormService $forms, LegalDocumentService $legal): View
    {
        $entry->load(['event', 'competition.slots' => fn ($q) => $q->where('is_active', true)->orderBy('starts_at')]);
        $event = $entry->event;

        return view('site.waitlist', [
            'entry' => $entry,
            'position' => $entry->position(),
            'formFields' => $entry->isActiveOffer() ? ['payer' => $forms->fields($event, 'payer'), 'participant' => $forms->fields($event, 'participant'), 'entry' => $forms->fields($event, 'entry')] : null,
            'legalDocuments' => $entry->isActiveOffer() ? $legal->currentFor($event) : collect(),
        ]);
    }

    public function accept(Request $request, WaitlistEntry $entry, RegistrationService $registrations): RedirectResponse
    {
        $input = $request->validate([
            'payer_name' => ['required', 'string', 'max:255'],
            'payer_phone' => ['nullable', 'string', 'max:40'],
            'payer_custom' => ['nullable', 'array'],
            'club_name' => ['nullable', 'string', 'max:255'],
            'custom' => ['nullable', 'array'],
            'entry' => ['nullable', 'array'],
            'slot' => ['nullable', 'integer'],
            'accept_terms' => ['accepted'],
            'consents' => ['nullable', 'array'],
            'consents.*' => ['nullable', 'in:1'],
        ]);
        $competitionId = $entry->competition_id;
        // Identity and e-mail come from the waiting-list entry; the offer is personal.
        $data = [
            'payer_name' => $input['payer_name'], 'payer_email' => $entry->email, 'payer_phone' => $input['payer_phone'] ?? $entry->phone,
            'payer_custom' => $input['payer_custom'] ?? [], 'consents' => $input['consents'] ?? [], 'accept_terms' => '1',
            'participants' => [[
                'first_name' => $entry->first_name, 'last_name' => $entry->last_name, 'club_name' => $input['club_name'] ?? $entry->club_name,
                'custom' => $input['custom'] ?? [], 'competitions' => [$competitionId],
                'slots' => ! empty($input['slot']) ? [$competitionId => (int) $input['slot']] : [],
                'entry' => isset($input['entry'][$competitionId]) ? [$competitionId => $input['entry'][$competitionId]] : [],
            ]],
        ];
        $order = $registrations->createManualOrder($entry->event, $data, null, [
            'ip' => $request->ip(), 'user_agent' => $request->userAgent(), 'waitlist_entry' => $entry,
        ]);
        try {
            Mail::to($order->payer_email)->queue(new OrderStatusMail($order->id, $order->status === 'paid' ? 'confirmed' : 'created'));
        } catch (\Throwable $e) {
            Log::error('Nie udało się zakolejkować wiadomości dla zamówienia', ['order_id' => $order->id, 'error' => $e->getMessage()]);
        }

        return redirect(URL::temporarySignedRoute('orders.show', now()->addDays(90), ['order' => $order->public_id]));
    }

    public function withdraw(WaitlistEntry $entry, WaitlistService $waitlist): RedirectResponse
    {
        $waitlist->withdraw($entry);

        return redirect($entry->signedUrl())->with('success', 'Zrezygnowano z listy rezerwowej.');
    }
}
