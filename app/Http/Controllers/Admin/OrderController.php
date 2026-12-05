<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\OrderStatusMail;
use App\Models\CompetitionEntry;
use App\Models\Event;
use App\Models\OrderStatusHistory;
use App\Models\RegistrationOrder;
use App\Services\AnonymizationService;
use App\Services\RegistrationService;
use App\Services\SecurityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $query = RegistrationOrder::with(['event', 'registrations.entries.competition'])->latest();
        if ($request->filled('status') && array_key_exists($request->status, RegistrationOrder::STATUS_LABELS)) {
            $query->where('status', $request->status);
        }
        if ($request->filled('event')) {
            $query->where('event_id', $request->integer('event'));
        }
        if ($request->filled('search')) {
            $term = '%'.$request->string('search').'%';
            $query->where(fn ($q) => $q->where('payer_name', 'like', $term)->orWhere('payer_email', 'like', $term)->orWhere('public_id', 'like', $term)
                ->orWhereHas('registrations', fn ($r) => $r->where('last_name', 'like', $term)));
        }

        return view('admin.orders', [
            'orders' => $query->paginate(20)->withQueryString(),
            'events' => Event::orderByDesc('starts_at')->get(['id', 'name']),
        ]);
    }

    public function show(RegistrationOrder $order): View
    {
        $order->load(['event', 'registrations.entries.competition', 'registrations.entries.startSlot', 'items', 'payments', 'consents', 'statusHistory.user', 'answers']);

        return view('admin.orders.show', compact('order'));
    }

    public function confirm(RegistrationOrder $order, RegistrationService $service): RedirectResponse
    {
        $service->confirmManual($order, auth()->id());
        $this->queueMail($order, 'confirmed');

        return back()->with('success', 'Wpłata potwierdzona, starty zatwierdzone.');
    }

    public function cancel(RegistrationOrder $order, RegistrationService $service): RedirectResponse
    {
        $service->cancelPending($order, auth()->id());

        return back()->with('success', 'Anulowano nieopłacone zamówienie.');
    }

    public function cancelEntry(Request $request, RegistrationOrder $order, CompetitionEntry $entry, RegistrationService $service): RedirectResponse
    {
        abort_unless($entry->registration()->value('order_id') === $order->id, 404);
        $data = $request->validate(['reason' => ['required', 'string', 'max:150']]);
        $service->cancelEntry($entry, auth()->id(), $data['reason']);

        return back()->with('success', 'Anulowano start.');
    }

    public function resendLink(RegistrationOrder $order): RedirectResponse
    {
        abort_if($order->anonymized_at !== null, 422);
        $this->queueMail($order, $order->status === 'paid' ? 'confirmed' : 'created');
        OrderStatusHistory::create(['order_id' => $order->id, 'user_id' => auth()->id(), 'from_status' => $order->status, 'to_status' => $order->status, 'note' => 'Ponownie wysłano link do zamówienia', 'created_at' => now()]);

        return back()->with('success', "Wysłano link do zamówienia na adres {$order->payer_email}.");
    }

    public function anonymize(Request $request, RegistrationOrder $order, AnonymizationService $service, SecurityLog $log): RedirectResponse
    {
        $request->validate(['confirm' => ['required', Rule::in(['ANONIMIZUJ'])]], ['confirm.in' => 'Wpisz ANONIMIZUJ, aby potwierdzić.']);
        $service->anonymize($order, auth()->id(), 'Anonimizacja na wniosek (art. 17 RODO)');
        $log->record('order_anonymized', null, null, ['order_id' => $order->id]);

        return back()->with('success', 'Dane osobowe zamówienia zostały zanonimizowane.');
    }

    private function queueMail(RegistrationOrder $order, string $kind): void
    {
        try {
            Mail::to($order->payer_email)->queue(new OrderStatusMail($order->id, $kind));
        } catch (\Throwable $e) {
            Log::error('Nie udało się zakolejkować wiadomości', ['order_id' => $order->id, 'error' => $e->getMessage()]);
        }
    }
}
