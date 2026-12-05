<?php

namespace App\Services;

use App\Contracts\PaymentGateway;
use App\Mail\OrderStatusMail;
use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Models\PaymentSetting;
use App\Models\RegistrationOrder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use RuntimeException;

class PaymentService
{
    public function gateway(string $provider = 'przelewy24'): PaymentGateway
    {
        $settings = PaymentSetting::where('provider', $provider)->first();
        if (! $settings || ! $settings->enabled) throw new RuntimeException('Wybrana bramka płatności jest wyłączona.');
        return match ($provider) { 'przelewy24' => new Payments\Przelewy24Gateway($settings), 'paynow' => new Payments\PaynowGateway($settings), 'autopay' => new Payments\AutopayGateway($settings), default => throw new RuntimeException('Nieobsługiwany dostawca płatności.') };
    }

    public function start(RegistrationOrder $order, string $provider = 'przelewy24'): array
    {
        if ($order->status !== 'pending_payment' || ($order->expires_at && now()->gte($order->expires_at))) throw new RuntimeException('To zamówienie nie może być już opłacone.');
        $gateway = $this->gateway($provider);
        $payment = Payment::create(['order_id' => $order->id, 'provider' => $provider, 'session_id' => (string) Str::uuid(), 'idempotency_key' => $provider === 'paynow' ? (string) Str::uuid() : null, 'amount_minor' => $order->total_minor, 'currency' => $order->currency, 'status' => 'started']);
        if ($provider === 'autopay') { $payment->update(['session_id' => 'AP'.strtoupper(base_convert((string) $payment->id, 10, 36)).strtoupper(Str::random(8))]); $payment->refresh(); }
        try {
            $result = $gateway->register($order, $payment);
            $payment->update(['status' => 'initiated', 'provider_token' => $result['token'], 'provider_payment_id' => $result['payment_id'] ?? null, 'idempotency_key' => $result['idempotency_key'] ?? $payment->idempotency_key]);
            return [$payment, $result['token'], $result];
        } catch (\Throwable $e) {
            $payment->update(['status' => 'requires_verification', 'last_error' => mb_substr($e->getMessage(), 0, 1000)]);
            throw $e;
        }
    }

    public function handleNotification(array $payload, bool $force = false): bool
    {
        $gateway = $this->gateway('przelewy24');
        if (! $gateway->validNotification($payload)) throw new RuntimeException('Nieprawidłowy podpis lub odbiorca powiadomienia.');
        $payment = Payment::where('provider', 'przelewy24')->where('session_id', $payload['sessionId'])->firstOrFail();
        if ((int) $payload['amount'] !== (int) $payment->amount_minor || (string) $payload['currency'] !== (string) $payment->currency || (int) $payload['originAmount'] !== (int) $payment->amount_minor) throw new RuntimeException('Niezgodna kwota lub waluta płatności.');
        $eventKey = 'p24:'.$payload['sessionId'].':'.$payload['orderId'];
        if (! $force && PaymentEvent::where('event_key', $eventKey)->exists()) return true;
        $verification = $gateway->verify($payment, $payload);
        DB::transaction(function () use ($payment, $payload, $eventKey, $verification, $force) {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($locked->verified_at) return;
            if (! $force) { try { PaymentEvent::create(['payment_id' => $locked->id, 'event_key' => $eventKey, 'payload' => $payload + ['verification' => $verification], 'received_at' => now()]); } catch (QueryException $e) { return; } }
            if (! $verification['ok']) { $locked->update(['status' => 'requires_verification', 'last_error' => 'Weryfikacja P24 nie powiodła się.']); return; }
            $locked->update(['status' => 'confirmed', 'operator_order_id' => $payload['orderId'], 'provider_method_id' => $payload['methodId'], 'verified_at' => now(), 'last_error' => null]);
            $order = RegistrationOrder::whereKey($locked->order_id)->lockForUpdate()->firstOrFail();
            if ($order->status === 'pending_payment' && (! $order->expires_at || now()->lt($order->expires_at))) {
                $order->update(['status' => 'paid', 'paid_at' => now()]); $order->registrations()->where('status', 'pending')->update(['status' => 'confirmed']);
                foreach ($order->registrations as $registration) $registration->entries()->where('status', 'held')->update(['status' => 'confirmed', 'confirmed_at' => now(), 'hold_expires_at' => null]);
                DB::afterCommit(fn () => Mail::to($order->payer_email)->queue(new OrderStatusMail($order->id, 'confirmed')));
            } elseif ($order->status !== 'paid') {
                $order->update(['status' => 'requires_intervention']);
            }
        }, 3);
        return true;
    }

    public function retry(Payment $payment): bool
    {
        $event = $payment->events()->latest('received_at')->first();
        if (! $event) throw new RuntimeException('Brak danych powiadomienia do ponownej weryfikacji.');
        if ($payment->provider === 'paynow') return $this->handlePaynowNotification($event->payload, $event->payload['__rawBody'] ?? json_encode($event->payload), $event->payload['__signature'] ?? null, true);
        return $this->handleNotification($event->payload, true);
    }

    public function handlePaynowNotification(array $payload, string $rawBody, ?string $signature, bool $force = false): bool
    {
        $gateway = $this->gateway('paynow');
        if (! $gateway->validNotification($payload, $rawBody, $signature)) throw new RuntimeException('Nieprawidłowy podpis powiadomienia Paynow.');
        $payment = Payment::where('provider', 'paynow')->where('provider_payment_id', $payload['paymentId'])->firstOrFail();
        if ($payload['externalId'] !== $payment->order()->value('public_id')) throw new RuntimeException('Niezgodne zamówienie Paynow.');
        $eventKey = 'paynow:'.$payload['paymentId'].':'.$payload['status'].':'.($payload['modifiedAt'] ?? '');
        if (! $force && PaymentEvent::where('event_key', $eventKey)->exists()) return true;
        $verification = strtoupper((string) $payload['status']) === 'CONFIRMED' ? $gateway->verify($payment, $payload) : ['ok' => false, 'response' => ['status' => $payload['status']]];
        DB::transaction(function () use ($payment, $payload, $rawBody, $signature, $eventKey, $verification, $force) {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if (! $force && PaymentEvent::where('event_key', $eventKey)->exists()) return;
            if (! $force) PaymentEvent::create(['payment_id' => $locked->id, 'event_key' => $eventKey, 'payload' => $payload + ['__rawBody' => $rawBody, '__signature' => $signature, 'verification' => $verification], 'received_at' => now()]);
            $status = strtoupper((string) $payload['status']);
            if ($locked->verified_at && $status !== 'CONFIRMED') return;
            if ($status === 'CONFIRMED' && $verification['ok']) {
                if ($locked->verified_at) { $locked->update(['status' => 'confirmed', 'last_error' => 'Dodatkowe potwierdzenie — wymaga rozliczenia.']); return; }
                $locked->update(['status' => 'confirmed', 'verified_at' => now(), 'last_error' => null]);
                $order = RegistrationOrder::whereKey($locked->order_id)->lockForUpdate()->firstOrFail();
                if ($order->status === 'pending_payment' && (! $order->expires_at || now()->lt($order->expires_at))) {
                    $order->update(['status' => 'paid', 'paid_at' => now()]); $order->registrations()->where('status', 'pending')->update(['status' => 'confirmed']);
                    foreach ($order->registrations as $registration) $registration->entries()->where('status', 'held')->update(['status' => 'confirmed', 'confirmed_at' => now(), 'hold_expires_at' => null]);
                    DB::afterCommit(fn () => Mail::to($order->payer_email)->queue(new OrderStatusMail($order->id, 'confirmed')));
                } elseif ($order->status !== 'paid') $order->update(['status' => 'requires_intervention']);
            } elseif (in_array($status, ['ERROR', 'CANCELLED'], true)) $locked->update(['status' => 'rejected']);
        }, 3);
        return true;
    }

    public function handleAutopayItn(string $encoded): string
    {
        if ($encoded === '' || strlen($encoded) > 65536) throw new RuntimeException('Nieprawidłowy rozmiar ITN Autopay.');
        $xml = base64_decode($encoded, true);
        if ($xml === false || $xml === '' || preg_match('/<!DOCTYPE|<!ENTITY/i', $xml)) throw new RuntimeException('Nieprawidłowe XML ITN Autopay.');
        $previous = libxml_use_internal_errors(true);
        try { $document = simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOBLANKS); } finally { libxml_use_internal_errors($previous); }
        if (! $document || $document->getName() !== 'transactionList' || ! isset($document->transactions->transaction->orderID)) throw new RuntimeException('Brak transakcji w ITN Autopay.');
        $data = [];
        $transaction = $document->transactions->transaction;
        foreach (['orderID','remoteID','amount','currency','gatewayID','paymentDate','paymentStatus','paymentStatusDetails','hash'] as $field) $data[$field] = isset($transaction->{$field}) ? (string) $transaction->{$field} : null;
        $data['serviceID'] = isset($document->serviceID) ? (string) $document->serviceID : null;
        $gateway = $this->gateway('autopay');
        $payment = Payment::where('provider', 'autopay')->where('session_id', $data['orderID'])->first();
        if (! $payment || ! $gateway instanceof Payments\AutopayGateway || ! $gateway->validItn($data) || $data['amount'] !== $gateway->formatAmount((int) $payment->amount_minor) || $data['currency'] !== $payment->currency) return $gateway->confirmationXml((string) $data['orderID'], 'NOTCONFIRMED');
        $eventKey = 'autopay:'.$data['orderID'].':'.$data['remoteID'].':'.$data['paymentStatus'];
        DB::transaction(function () use ($payment, $data, $eventKey, $gateway) {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $wasVerified = (bool) $locked->verified_at;
            if (! PaymentEvent::where('event_key', $eventKey)->exists()) PaymentEvent::create(['payment_id' => $locked->id, 'event_key' => $eventKey, 'payload' => $data, 'received_at' => now()]);
            $status = strtoupper((string) $data['paymentStatus']);
            $failureAfterSuccess = $status === 'FAILURE' && ($wasVerified || RegistrationOrder::whereKey($locked->order_id)->value('status') === 'paid');
            $locked->update(['provider_payment_id' => $data['remoteID'], 'status' => $status === 'SUCCESS' || $failureAfterSuccess ? 'confirmed' : ($status === 'FAILURE' ? 'rejected' : 'initiated'), 'verified_at' => $status === 'SUCCESS' ? ($locked->verified_at ?: now()) : $locked->verified_at, 'last_error' => $failureAfterSuccess ? 'Autopay przysłał późniejsze FAILURE dla wcześniej potwierdzonej płatności.' : ($status === 'FAILURE' ? ($data['paymentStatusDetails'] ?: 'Autopay odrzucił płatność.') : null)]);
            if ($status !== 'SUCCESS' || $wasVerified) return;
            $order = RegistrationOrder::whereKey($locked->order_id)->lockForUpdate()->firstOrFail();
            if ($order->status === 'pending_payment' && (! $order->expires_at || now()->lt($order->expires_at))) { $order->update(['status' => 'paid', 'paid_at' => now()]); $order->registrations()->where('status', 'pending')->update(['status' => 'confirmed']); foreach ($order->registrations as $registration) $registration->entries()->where('status', 'held')->update(['status' => 'confirmed', 'confirmed_at' => now(), 'hold_expires_at' => null]); DB::afterCommit(fn () => Mail::to($order->payer_email)->queue(new OrderStatusMail($order->id, 'confirmed'))); }
            elseif ($order->status !== 'paid') $order->update(['status' => 'requires_intervention']);
        }, 3);
        return $gateway->confirmationXml($data['orderID'], 'CONFIRMED');
    }
}
