<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Mail\OrderStatusMail;
use App\Models\Event;
use App\Models\RegistrationOrder;
use App\Services\RegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function store(Request $request, Event $event, RegistrationService $service): RedirectResponse
    {
        $data = $request->validate([
            'payer_name' => ['required', 'string', 'max:255'],
            'payer_email' => ['required', 'email', 'max:255'],
            'payer_phone' => ['nullable', 'string', 'max:40'],
            'payer_custom' => ['nullable', 'array'],
            'participants' => ['required', 'array', 'min:1', 'max:10'],
            'participants.*.first_name' => ['required', 'string', 'max:100'],
            'participants.*.last_name' => ['required', 'string', 'max:100'],
            'participants.*.club_name' => ['nullable', 'string', 'max:255'],
            'participants.*.custom' => ['nullable', 'array'],
            'participants.*.entry' => ['nullable', 'array'],
            'participants.*.competitions' => ['required', 'array', 'min:1'],
            'participants.*.competitions.*' => ['required', 'integer'],
            'participants.*.slots' => ['nullable', 'array'],
            'participants.*.slots.*' => ['nullable', 'integer'],
            'accept_terms' => ['accepted'],
            'consents' => ['nullable', 'array'],
            'consents.*' => ['nullable', 'in:1'],
        ]);
        if (! $event->isOpen()) {
            throw ValidationException::withMessages(['event' => 'Zapisy są obecnie zamknięte.']);
        }
        $order = $service->createManualOrder($event, $data, null, ['ip' => $request->ip(), 'user_agent' => $request->userAgent()]);
        try {
            Mail::to($order->payer_email)->queue(new OrderStatusMail($order->id, $order->status === 'paid' ? 'confirmed' : 'created'));
        } catch (\Throwable $e) {
            Log::error('Nie udało się zakolejkować wiadomości dla zamówienia', [
                'order_id' => $order->id, 'error' => $e->getMessage(),
            ]);
        }
        return redirect(URL::temporarySignedRoute('orders.show', now()->addDays(90), ['order' => $order->public_id]));
    }

    public function showOrder(Request $request, RegistrationOrder $order): View
    {
        // The signed middleware has authorized this exact URL. Keep its original expiry.
        $request->session()->put('order_access_urls.'.$order->public_id, $request->fullUrl());
        $order->load(['event', 'registrations.entries.competition', 'registrations.entries.startSlot', 'items', 'consents']);
        return view('site.order', compact('order'));
    }
}
