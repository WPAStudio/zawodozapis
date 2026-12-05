<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGateway;
use App\Models\Payment;
use App\Models\PaymentSetting;
use App\Models\RegistrationOrder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class Przelewy24Gateway implements PaymentGateway
{
    public function __construct(private readonly PaymentSetting $settings) {}
    public function provider(): string { return 'przelewy24'; }
    private function value(string $field): string { return Crypt::decryptString($this->settings->{$field.'_encrypted'} ?? ''); }
    private function baseUrl(): string { return $this->settings->environment === 'production' ? 'https://secure.przelewy24.pl' : 'https://sandbox.przelewy24.pl'; }
    private function sign(array $data): string { return hash('sha384', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); }
    private function request()
    {
        if (! $this->settings->merchant_id || ! $this->settings->pos_id) throw new RuntimeException('Brak identyfikatorów Przelewy24.');
        return Http::withBasicAuth((string) $this->settings->pos_id, $this->value('secret'))->acceptJson()->asJson()->connectTimeout(5)->timeout(15);
    }
    public function testAccess(): array
    {
        $response = $this->request()->get($this->baseUrl().'/api/v1/testAccess');
        return ['ok' => $response->successful() && $response->json('data') === true, 'status' => $response->status(), 'error' => $response->json('error')];
    }
    public function register(RegistrationOrder $order, Payment $payment): array
    {
        $payload = ['merchantId' => (int) $this->settings->merchant_id, 'posId' => (int) $this->settings->pos_id, 'sessionId' => $payment->session_id, 'amount' => $payment->amount_minor, 'currency' => $payment->currency, 'description' => 'Zawodozapis '.$order->public_id, 'email' => $order->payer_email, 'client' => $order->payer_name, 'country' => 'PL', 'language' => 'pl', 'urlReturn' => route('payments.return', ['order' => $order->public_id, 'payment' => $payment->id]), 'urlStatus' => route('payments.notify'), 'sign' => $this->sign(['sessionId' => $payment->session_id, 'merchantId' => (int) $this->settings->merchant_id, 'amount' => $payment->amount_minor, 'currency' => $payment->currency, 'crc' => $this->value('crc')])];
        $response = $this->request()->post($this->baseUrl().'/api/v1/transaction/register', $payload);
        if (! $response->successful() || ! $response->json('data.token')) throw new RuntimeException('Przelewy24 nie zarejestrowało transakcji.');
        return ['token' => $response->json('data.token'), 'response' => $response->json()];
    }
    public function validNotification(array $payload, ?string $rawBody = null, ?string $signature = null): bool
    {
        $required = ['merchantId', 'posId', 'sessionId', 'amount', 'originAmount', 'currency', 'orderId', 'methodId', 'statement', 'sign'];
        foreach ($required as $key) if (! array_key_exists($key, $payload)) return false;
        if ((int) $payload['merchantId'] !== (int) $this->settings->merchant_id || (int) $payload['posId'] !== (int) $this->settings->pos_id) return false;
        $data = ['merchantId' => (int) $payload['merchantId'], 'posId' => (int) $payload['posId'], 'sessionId' => (string) $payload['sessionId'], 'amount' => (int) $payload['amount'], 'originAmount' => (int) $payload['originAmount'], 'currency' => (string) $payload['currency'], 'orderId' => (int) $payload['orderId'], 'methodId' => (int) $payload['methodId'], 'statement' => (string) $payload['statement'], 'crc' => $this->value('crc')];
        return hash_equals($this->sign($data), (string) $payload['sign']);
    }
    public function verify(Payment $payment, array $notification): array
    {
        $payload = ['merchantId' => (int) $this->settings->merchant_id, 'posId' => (int) $this->settings->pos_id, 'sessionId' => $payment->session_id, 'amount' => $payment->amount_minor, 'currency' => $payment->currency, 'orderId' => (int) $notification['orderId'], 'sign' => $this->sign(['sessionId' => $payment->session_id, 'orderId' => (int) $notification['orderId'], 'amount' => $payment->amount_minor, 'currency' => $payment->currency, 'crc' => $this->value('crc')])];
        $response = $this->request()->put($this->baseUrl().'/api/v1/transaction/verify', $payload);
        return ['ok' => $response->successful() && $response->json('data.status') === 'success', 'response' => $response->json(), 'status' => $response->status()];
    }
}
