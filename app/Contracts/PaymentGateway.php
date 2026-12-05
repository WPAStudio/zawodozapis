<?php
namespace App\Contracts;
use App\Models\Payment;
use App\Models\RegistrationOrder;
interface PaymentGateway { public function provider(): string; public function testAccess(): array; public function register(RegistrationOrder $order, Payment $payment): array; public function verify(Payment $payment, array $notification): array; public function validNotification(array $payload, ?string $rawBody = null, ?string $signature = null): bool; }
