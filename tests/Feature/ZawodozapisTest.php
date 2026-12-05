<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\Event;
use App\Models\RegistrationOrder;
use App\Models\StartSlot;
use App\Models\FormAnswer;
use App\Models\Payment;
use App\Models\PaymentSetting;
use App\Services\Payments\PaynowGateway;
use App\Services\Payments\AutopayGateway;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use App\Models\User;
use App\Services\RegistrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ZawodozapisTest extends TestCase
{
    use RefreshDatabase;

    private function eventWithCompetition(int $capacity = 2): array
    {
        $event = Event::create([
            'name' => 'Zawody testowe', 'slug' => 'zawody-testowe',
            'starts_at' => now()->addDays(10)->startOfDay()->addHours(10), 'ends_at' => now()->addDays(10)->startOfDay()->addHours(15),
            'status' => 'published', 'registration_enabled' => true,
        ]);
        $competition = $event->competitions()->create([
            'name' => 'Karabin 100 m', 'code' => 'K100', 'price_minor' => 4500,
            'capacity' => $capacity, 'is_active' => true,
        ]);
        return [$event, $competition];
    }

    private function requestData(Competition $competition): array
    {
        return [
            'payer_name' => 'Jan Testowy', 'payer_email' => 'jan@example.com',
            'participants' => [
                ['first_name' => 'Jan', 'last_name' => 'Testowy', 'competitions' => [$competition->id]],
                ['first_name' => 'Anna', 'last_name' => 'Testowa', 'competitions' => [$competition->id]],
            ],
            'accept_terms' => '1',
        ];
    }

    public function test_guest_can_see_published_event_but_not_admin(): void
    {
        [$event] = $this->eventWithCompetition();
        $this->get(route('events.show', $event->slug))->assertOk()->assertSee('Zawody testowe');
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_group_registration_creates_one_order_and_two_competitors(): void
    {
        Mail::fake();
        [$event, $competition] = $this->eventWithCompetition();
        $response = $this->post(route('registrations.store', $event->slug), $this->requestData($competition));
        $response->assertRedirect();
        $order = RegistrationOrder::firstOrFail();
        $this->assertSame('pending_payment', $order->status);
        $this->assertSame(9000, $order->total_minor);
        $this->assertCount(2, $order->registrations);
        $this->assertSame(2, $competition->occupied());
    }

    public function test_capacity_is_respected(): void
    {
        [$event, $competition] = $this->eventWithCompetition(1);
        $this->expectException(ValidationException::class);
        app(RegistrationService::class)->createManualOrder($event, $this->requestData($competition));
    }

    public function test_manual_confirmation_is_idempotently_rejected_if_repeated(): void
    {
        [$event, $competition] = $this->eventWithCompetition();
        $service = app(RegistrationService::class);
        $order = $service->createManualOrder($event, $this->requestData($competition));
        $user = User::factory()->create();
        $service->confirmManual($order, $user->id);
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame(2, $competition->entries()->where('status', 'confirmed')->count());
        $this->expectException(ValidationException::class);
        $service->confirmManual($order, $user->id);
    }

    public function test_expired_orders_release_capacity(): void
    {
        [$event, $competition] = $this->eventWithCompetition();
        $service = app(RegistrationService::class);
        $order = $service->createManualOrder($event, $this->requestData($competition));
        $this->travel(3)->days();
        $service->expireOrders();
        $this->assertSame('expired', $order->fresh()->status);
        $this->assertSame(0, $competition->occupied());
    }
    public function test_free_competition_is_confirmed_without_payment(): void
    {
        [$event, $competition] = $this->eventWithCompetition();
        $competition->update(['price_minor' => 0]);
        $service = app(RegistrationService::class);
        $order = $service->createManualOrder($event, $this->requestData($competition));
        $this->assertSame(0, $order->total_minor);
        $this->assertSame('paid', $order->status);
        $this->assertNull($order->expires_at);
        $this->assertSame(2, $competition->entries()->where('status', 'confirmed')->count());
    }

    public function test_order_details_require_a_valid_signed_link(): void
    {
        [$event, $competition] = $this->eventWithCompetition();
        $order = app(RegistrationService::class)->createManualOrder($event, $this->requestData($competition));
        $this->get(route('orders.show', $order->public_id))->assertForbidden();
        $signed = \Illuminate\Support\Facades\URL::temporarySignedRoute('orders.show', now()->addHour(), ['order' => $order->public_id]);
        $this->get($signed)->assertOk()->assertSee('Twoje zgłoszenie');
    }

    public function test_slot_capacity_is_respected_atomically_by_registration_service(): void
    {
        [$event, $competition] = $this->eventWithCompetition(10);
        $competition->update(['start_time_required' => true]);
        $slot = $competition->slots()->create([
            'starts_at' => $event->starts_at->copy()->addHour(), 'ends_at' => $event->starts_at->copy()->addHours(2), 'capacity' => 1,
        ]);
        $data = $this->requestData($competition);
        $data['participants'] = [$data['participants'][0] + ['slots' => [$competition->id => $slot->id]]];
        app(RegistrationService::class)->createManualOrder($event, $data);
        $second = $data;
        $second['participants'][0]['first_name'] = 'Anna';
        $this->expectException(ValidationException::class);
        app(RegistrationService::class)->createManualOrder($event, $second);
    }

    public function test_admin_slot_generator_skips_duplicates(): void
    {
        [$event, $competition] = $this->eventWithCompetition();
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('admin.competitions.slots.generate', [$event, $competition]), [
            'date' => $event->starts_at->format('Y-m-d'), 'starts_at' => $event->starts_at->copy()->startOfMinute()->addMinute()->format('H:i'),
            'ends_at' => $event->starts_at->copy()->startOfMinute()->addMinutes(61)->format('H:i'), 'duration' => 30, 'capacity' => 5,
        ])->assertRedirect();
        $this->assertSame(2, StartSlot::where('competition_id', $competition->id)->count());
    }

    public function test_required_custom_field_is_validated_and_saved_as_a_snapshot(): void
    {
        Mail::fake();
        [$event, $competition] = $this->eventWithCompetition();
        $field = $event->formFields()->create(['scope' => 'participant', 'key' => 'licencja', 'label' => 'Licencja PZSS', 'type' => 'text', 'is_required' => true, 'is_active' => true]);
        $data = $this->requestData($competition);
        $data['participants'][0]['custom'] = ['licencja' => 'PZSS-123'];
        $data['participants'][1]['custom'] = ['licencja' => 'PZSS-456'];
        $this->post(route('registrations.store', $event->slug), $data)->assertRedirect();
        $this->assertDatabaseHas('form_answers', ['form_field_id' => $field->id, 'field_label' => 'Licencja PZSS', 'value' => 'PZSS-123']);
        $invalid = $this->requestData($competition);
        $this->post(route('registrations.store', $event->slug), $invalid)->assertSessionHasErrors('participants.0.custom.licencja');
        $this->assertSame(1, RegistrationOrder::count());
    }

    public function test_przelewy24_payment_is_confirmed_only_after_verified_notification_and_is_idempotent(): void
    {
        Mail::fake(); Http::fake([
            '*/api/v1/transaction/register' => Http::response(['data' => ['token' => 'test-token']], 200),
            '*/api/v1/transaction/verify' => Http::response(['data' => ['status' => 'success'], 'responseCode' => 0], 200),
        ]);
        [$event, $competition] = $this->eventWithCompetition();
        PaymentSetting::create(['provider' => 'przelewy24', 'enabled' => true, 'environment' => 'sandbox', 'merchant_id' => 123, 'pos_id' => 123, 'crc_encrypted' => Crypt::encryptString('crc'), 'secret_encrypted' => Crypt::encryptString('secret')]);
        $order = app(\App\Services\RegistrationService::class)->createManualOrder($event, $this->requestData($competition));
        [$payment] = app(\App\Services\PaymentService::class)->start($order);
        $notification = ['merchantId' => 123, 'posId' => 123, 'sessionId' => $payment->session_id, 'amount' => $payment->amount_minor, 'originAmount' => $payment->amount_minor, 'currency' => 'PLN', 'orderId' => 98765, 'methodId' => 1, 'statement' => 'test'];
        $notification['sign'] = hash('sha384', json_encode($notification + ['crc' => 'crc'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $this->postJson(route('payments.notify'), $notification)->assertOk();
        $this->assertSame('paid', $order->fresh()->status);
        $this->postJson(route('payments.notify'), $notification)->assertOk();
        $this->assertSame(1, $payment->events()->count());
        Mail::assertQueued(\App\Mail\OrderStatusMail::class, 1);
    }

    public function test_przelewy24_rejects_invalid_notification_signature(): void
    {
        PaymentSetting::create(['provider' => 'przelewy24', 'enabled' => true, 'environment' => 'sandbox', 'merchant_id' => 123, 'pos_id' => 123, 'crc_encrypted' => Crypt::encryptString('crc'), 'secret_encrypted' => Crypt::encryptString('secret')]);
        $this->postJson(route('payments.notify'), ['sessionId' => 'fake', 'sign' => 'bad'])->assertStatus(400);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_paynow_uses_v3_signature_idempotency_and_confirms_after_status_check(): void
    {
        Mail::fake();
        $settings = PaymentSetting::create(['provider' => 'paynow', 'enabled' => true, 'environment' => 'sandbox', 'crc_encrypted' => Crypt::encryptString('97a55694-5478-43b5-b406-fb49ebfdd2b5'), 'secret_encrypted' => Crypt::encryptString('b305b996-bca5-4404-a0b7-2ccea3d2b64b')]);
        $gateway = new PaynowGateway($settings);
        $this->assertSame('fXwLZRwo0WiGll90PPl5oULX9VKA0gpFA/3+E+NRp5E=', $gateway->signature('', 'd243fdb3-c287-484a-bb9c-58536f2794c1'));
        Http::fake(['*/v3/payments' => Http::response(['paymentId' => 'PBLX-1', 'redirectUrl' => 'https://paynow.test/PBLX-1', 'status' => 'NEW'], 201), '*/v3/payments/PBLX-1' => Http::response(['paymentId' => 'PBLX-1', 'status' => 'CONFIRMED', 'amount' => 9000, 'currency' => 'PLN'], 200)]);
        [$event, $competition] = $this->eventWithCompetition();
        $order = app(RegistrationService::class)->createManualOrder($event, $this->requestData($competition));
        $payment = app(\App\Services\PaymentService::class)->start($order, 'paynow')[0];
        $payload = ['paymentId' => 'PBLX-1', 'externalId' => $order->public_id, 'status' => 'CONFIRMED', 'modifiedAt' => '2026-10-30T12:00:00'];
        $raw = json_encode($payload, JSON_UNESCAPED_SLASHES);
        $this->withHeader('Signature', base64_encode(hash_hmac('sha256', $raw, 'b305b996-bca5-4404-a0b7-2ccea3d2b64b', true)))->postJson(route('payments.paynow.notify'), $payload)->assertOk();
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame('PBLX-1', $payment->fresh()->provider_payment_id);
    }

    public function test_autopay_formats_amount_and_confirms_signed_itn_idempotently(): void
    {
        Mail::fake();
        [$event, $competition] = $this->eventWithCompetition();
        $settings = PaymentSetting::create(['provider' => 'autopay', 'enabled' => true, 'environment' => 'sandbox', 'service_id' => '2', 'hash_algorithm' => 'sha256', 'secret_encrypted' => Crypt::encryptString('2test2')]);
        $gateway = new AutopayGateway($settings);
        $this->assertSame('0.01', $gateway->formatAmount(1));
        $this->assertSame('90.00', $gateway->formatAmount(9000));
        $this->assertSame(hash('sha256', '2|100|1.50|2test2'), $gateway->hashValues(['2', '100', '1.50']));
        $order = app(RegistrationService::class)->createManualOrder($event, $this->requestData($competition));
        [$payment] = app(\App\Services\PaymentService::class)->start($order, 'autopay');
        $data = ['serviceID' => '2', 'orderID' => $payment->session_id, 'remoteID' => 'REMOTE-1', 'amount' => '90.00', 'currency' => 'PLN', 'gatewayID' => '1', 'paymentDate' => '2026-10-30T12:00:00', 'paymentStatus' => 'SUCCESS', 'paymentStatusDetails' => 'OK'];
        $data['hash'] = $gateway->hashValues(array_values($data));
        $xml = '<transactionList><serviceID>2</serviceID><transactions><transaction>'.collect($data)->map(fn ($value, $key) => '<'.$key.'>'.e($value).'</'.$key.'>')->implode('').'</transaction></transactions></transactionList>';
        $encoded = base64_encode($xml);
        $this->post(route('payments.autopay.itn'), ['transactions' => $encoded])->assertOk()->assertSee('CONFIRMED');
        $this->post(route('payments.autopay.itn'), ['transactions' => $encoded])->assertOk();
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame(1, $payment->events()->count());
        Mail::assertQueued(\App\Mail\OrderStatusMail::class, 1);
    }

}
