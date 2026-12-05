<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGateway;
use App\Models\Payment;
use App\Models\PaymentSetting;
use App\Models\RegistrationOrder;
use Illuminate\Support\Facades\Crypt;
use RuntimeException;

class AutopayGateway implements PaymentGateway
{
    public function __construct(private readonly PaymentSetting $settings) {}

    public function provider(): string { return 'autopay'; }

    public function serviceId(): string
    {
        if (! $this->settings->service_id) throw new RuntimeException('Brak ServiceID Autopay.');
        return (string) $this->settings->service_id;
    }

    private function secret(): string { return Crypt::decryptString($this->settings->secret_encrypted ?? ''); }
    private function algorithm(): string
    {
        $algorithm = strtolower((string) ($this->settings->hash_algorithm ?: 'sha256'));
        if (! in_array($algorithm, ['sha256', 'sha512'], true)) throw new RuntimeException('Nieobsługiwany algorytm hash Autopay.');
        return $algorithm;
    }
    public function actionUrl(): string { return ($this->settings->environment === 'production' ? 'https://pay.autopay.eu' : 'https://testpay.autopay.eu').'/gkpge'; }

    public function formatAmount(int $minor): string
    {
        if ($minor < 1 || $minor > 10000000) throw new RuntimeException('Kwota Autopay musi mieścić się w zakresie 0,01–100 000,00 PLN.');
        return intdiv($minor, 100).'.'.str_pad((string) ($minor % 100), 2, '0', STR_PAD_LEFT);
    }

    public function hashValues(array $values): string
    {
        $values = array_values(array_filter($values, static fn ($value) => $value !== null && $value !== ''));
        return hash($this->algorithm(), implode('|', $values).'|'.$this->secret());
    }

    public function register(RegistrationOrder $order, Payment $payment): array
    {
        $amount = $this->formatAmount((int) $payment->amount_minor);
        $fields = ['ServiceID' => $this->serviceId(), 'OrderID' => $payment->session_id, 'Amount' => $amount, 'Description' => 'Zawodozapis '.$order->public_id, 'Currency' => $payment->currency, 'CustomerEmail' => $order->payer_email];
        $fields['Hash'] = $this->hashValues(array_values($fields));
        return ['token' => $this->actionUrl(), 'payment_id' => null, 'form' => $fields, 'response' => []];
    }

    public function verify(Payment $payment, array $notification): array
    {
        return ['ok' => strtoupper((string) ($notification['paymentStatus'] ?? '')) === 'SUCCESS', 'response' => $notification];
    }

    public function validNotification(array $payload, ?string $rawBody = null, ?string $signature = null): bool { return false; }

    public function validItn(array $data): bool
    {
        if (($data['serviceID'] ?? '') !== $this->serviceId()) return false;
        $values = [$data['serviceID'] ?? null, $data['orderID'] ?? null, $data['remoteID'] ?? null, $data['amount'] ?? null, $data['currency'] ?? null, $data['gatewayID'] ?? null, $data['paymentDate'] ?? null, $data['paymentStatus'] ?? null, $data['paymentStatusDetails'] ?? null];
        return isset($data['hash']) && hash_equals($this->hashValues($values), (string) $data['hash']);
    }

    public function confirmationXml(string $orderId, string $confirmation): string
    {
        $hash = $this->hashValues([$this->serviceId(), $orderId, $confirmation]);
        $escape = static fn (string $value): string => htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        return '<?xml version="1.0" encoding="UTF-8"?><confirmationList><serviceID>'.$escape($this->serviceId()).'</serviceID><transactionsConfirmations><transactionConfirmed><orderID>'.$escape($orderId).'</orderID><confirmation>'.$escape($confirmation).'</confirmation><hash>'.$escape($hash).'</hash></transactionConfirmed></transactionsConfirmations></confirmationList>';
    }

    public function testAccess(): array { return ['ok' => false, 'status' => 0, 'error' => 'Autopay nie udostępnia bezpiecznego endpointu testowego; konfiguracja jest sprawdzana przy rozpoczęciu transakcji.']; }
}
