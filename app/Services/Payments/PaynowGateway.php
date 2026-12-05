<?php
namespace App\Services\Payments;
use App\Contracts\PaymentGateway;
use App\Models\Payment;
use App\Models\PaymentSetting;
use App\Models\RegistrationOrder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class PaynowGateway implements PaymentGateway
{
    public function __construct(private readonly PaymentSetting $settings) {}
    public function provider(): string { return 'paynow'; }
    private function secret(): string { return Crypt::decryptString($this->settings->secret_encrypted ?? ''); }
    private function apiKey(): string { return Crypt::decryptString($this->settings->crc_encrypted ?? ''); }
    private function baseUrl(): string { return $this->settings->environment === 'production' ? 'https://api.paynow.pl' : 'https://api.sandbox.paynow.pl'; }
    private function json(array $body): string { return json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); }
    public function signature(string $body, string $idempotencyKey, array $parameters = []): string { $headers = ['Api-Key' => $this->apiKey(), 'Idempotency-Key' => $idempotencyKey]; ksort($headers); ksort($parameters); $packet = json_encode(['headers' => $headers, 'parameters' => (object) $parameters, 'body' => $body], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); return base64_encode(hash_hmac('sha256', $packet, $this->secret(), true)); }
    private function request(string $body, string $key, array $parameters = []) { return Http::withHeaders(['Api-Key' => $this->apiKey(), 'Signature' => $this->signature($body, $key, $parameters), 'Idempotency-Key' => $key, 'Accept' => 'application/json'])->asJson()->connectTimeout(5)->timeout(15); }
    public function testAccess(): array { return ['ok' => false, 'status' => 0, 'error' => 'Paynow nie udostępnia dedykowanego endpointu testowego. Test następuje przy rejestracji płatności.']; }
    public function register(RegistrationOrder $order, Payment $payment): array
    {
        $parts = preg_split('/\s+/', trim($order->payer_name), 2); $body = ['amount' => $payment->amount_minor, 'currency' => $payment->currency, 'externalId' => $order->public_id, 'description' => 'Zawodozapis '.$order->public_id, 'continueUrl' => route('payments.return', ['order' => $order->public_id]), 'buyer' => ['email' => $order->payer_email, 'firstName' => $parts[0] ?? $order->payer_name, 'lastName' => $parts[1] ?? ''], 'orderItems' => [['name' => 'Zgłoszenie na zawody', 'category' => 'sport', 'quantity' => 1, 'price' => $payment->amount_minor]], 'validityTime' => 3600];
        $key = $payment->idempotency_key ?: (string) Str::uuid(); $response = $this->request($this->json($body), $key)->post($this->baseUrl().'/v3/payments', $body);
        if (! $response->successful() || ! $response->json('paymentId') || ! $response->json('redirectUrl')) throw new RuntimeException('Paynow nie zarejestrował płatności.');
        return ['token' => $response->json('redirectUrl'), 'payment_id' => $response->json('paymentId'), 'idempotency_key' => $key, 'response' => $response->json()];
    }
    public function validNotification(array $payload, ?string $rawBody = null, ?string $signature = null): bool { return $rawBody !== null && $signature !== null && isset($payload['paymentId'], $payload['externalId'], $payload['status']) && hash_equals(base64_encode(hash_hmac('sha256', $rawBody, $this->secret(), true)), $signature); }
    public function verify(Payment $payment, array $notification): array { $key = (string) Str::uuid(); $response = $this->request('', $key)->get($this->baseUrl().'/v3/payments/'.$payment->provider_payment_id); return ['ok' => $response->successful() && $response->json('status') === 'CONFIRMED' && (int) $response->json('amount') === (int) $payment->amount_minor && $response->json('currency') === $payment->currency, 'response' => $response->json(), 'status' => $response->status()]; }
}
