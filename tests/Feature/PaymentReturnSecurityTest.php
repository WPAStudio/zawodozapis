<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\PaymentSetting;
use App\Models\RegistrationOrder;
use App\Services\RegistrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PaymentReturnSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function createOrder(): RegistrationOrder
    {
        $event = Event::create([
            'name' => 'Private event', 'slug' => 'private-'.Event::count(),
            'starts_at' => now()->addDays(10), 'ends_at' => now()->addDays(11),
            'status' => 'published', 'registration_enabled' => true,
        ]);
        $competition = $event->competitions()->create([
            'name' => 'Private competition', 'code' => 'TEST', 'price_minor' => 4500,
            'capacity' => 10, 'is_active' => true,
        ]);

        return app(RegistrationService::class)->createManualOrder($event, [
            'payer_name' => 'Private payer', 'payer_email' => 'private@example.test',
            'payer_phone' => '123456789',
            'participants' => [[
                'first_name' => 'Private', 'last_name' => 'Competitor',
                'competitions' => [$competition->id],
            ]],
        ]);
    }

    public function test_uuid_alone_does_not_disclose_details_or_issue_an_access_link(): void
    {
        $order = $this->createOrder();

        $this->get(route('payments.return', $order))->assertOk()
            ->assertDontSee('signature=')->assertDontSee(route('orders.show', $order))
            ->assertDontSee($order->payer_name)->assertDontSee($order->payer_email)
            ->assertDontSee($order->payer_phone)->assertDontSee('Private event')
            ->assertDontSee('Private Competitor')->assertDontSee($order->public_id);
        $this->get(route('orders.show', $order))->assertForbidden();
    }

    public static function invalidAuthorizations(): array
    {
        return [['tampered'], ['expired']];
    }

    #[DataProvider('invalidAuthorizations')]
    public function test_invalid_order_authorization_cannot_be_renewed_on_return(string $kind): void
    {
        $order = $this->createOrder();
        $url = URL::temporarySignedRoute('orders.show', $kind === 'expired' ? now()->subMinute() : now()->addHour(), ['order' => $order->public_id]);
        if ($kind === 'tampered') {
            $url = preg_replace('/signature=[^&]+/', 'signature=invalid', $url);
        }

        $this->get($url)->assertForbidden();
        $this->get(route('payments.return', $order))->assertOk()->assertDontSee('signature=');

        // Even a previously stored URL must be revalidated before being shown.
        $this->withSession(['order_access_urls' => [$order->public_id => $url]])
            ->get(route('payments.return', $order))->assertOk()->assertDontSee('signature=');
    }

    public function test_valid_order_link_is_reused_without_extending_its_expiration(): void
    {
        $order = $this->createOrder();
        $url = URL::temporarySignedRoute('orders.show', now()->addMinutes(5), ['order' => $order->public_id]);

        $this->get($url)->assertOk()->assertSee('Private Competitor');
        $this->get(route('payments.return', $order))->assertOk()->assertSee($url)
            ->assertViewHas('orderUrl', $url);
        $this->travel(6)->minutes();
        $this->get(route('payments.return', $order))->assertOk()->assertDontSee('signature=');
        $this->get($url)->assertForbidden();
    }

    public function test_authorization_for_another_order_does_not_grant_access(): void
    {
        $order = $this->createOrder();
        $other = $this->createOrder();
        $url = URL::temporarySignedRoute('orders.show', now()->addHour(), ['order' => $other->public_id]);

        $this->get($url)->assertOk();
        $this->get(route('payments.return', $order))->assertOk()->assertDontSee('signature=');
        $this->withSession(['order_access_urls' => [$order->public_id => $url]])
            ->get(route('payments.return', $order))->assertOk()->assertDontSee('signature=');
    }

    public function test_forged_return_parameters_do_not_authorize_access(): void
    {
        $order = $this->createOrder();

        $this->get(route('payments.return', [
            'order' => $order->public_id, 'signature' => 'invalid',
            'expires' => now()->addYear()->timestamp, 'status' => 'SUCCESS', 'payment' => 1,
        ]))->assertOk()->assertDontSee('signature=')->assertDontSee($order->public_id);
        $this->assertSame('pending_payment', $order->fresh()->status);
        $this->assertNull($order->paid_at);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_registration_redirect_establishes_the_legitimate_return_flow(): void
    {
        Mail::fake();
        $existing = $this->createOrder();
        $competition = $existing->event->competitions()->firstOrFail();
        $response = $this->post(route('registrations.store', $existing->event), [
            'payer_name' => 'New payer', 'payer_email' => 'new@example.test',
            'participants' => [['first_name' => 'New', 'last_name' => 'Competitor', 'competitions' => [$competition->id]]],
            'accept_terms' => '1',
        ])->assertRedirect();
        $order = RegistrationOrder::latest('id')->firstOrFail();
        $url = $response->headers->get('Location');

        $this->get($url)->assertOk();
        $this->get(route('payments.return', $order))->assertOk()->assertViewHas('orderUrl', $url);
    }

    public static function providers(): array
    {
        return [['przelewy24'], ['paynow'], ['autopay']];
    }

    #[DataProvider('providers')]
    public function test_payment_initiation_and_return_preserve_access_and_financial_state(string $provider): void
    {
        Mail::fake();
        Http::preventStrayRequests();
        Http::fake([
            '*/api/v1/transaction/register' => Http::response(['data' => ['token' => 'test-token']]),
            '*/v3/payments' => Http::response(['paymentId' => 'TEST-1', 'redirectUrl' => 'https://paynow.test/TEST-1'], 201),
        ]);
        PaymentSetting::create([
            'provider' => $provider, 'enabled' => true, 'environment' => 'sandbox',
            'merchant_id' => 123, 'pos_id' => 123, 'service_id' => '2', 'hash_algorithm' => 'sha256',
            'crc_encrypted' => Crypt::encryptString('test-api-key'),
            'secret_encrypted' => Crypt::encryptString('test-secret'),
        ]);
        $order = $this->createOrder();
        $url = URL::temporarySignedRoute('orders.show', now()->addHour(), ['order' => $order->public_id]);
        $this->get($url)->assertOk();
        $startUrl = URL::temporarySignedRoute($provider === 'przelewy24' ? 'payments.start' : 'payments.start.provider', now()->addMinutes(10), [
            'order' => $order->public_id,
        ] + ($provider === 'przelewy24' ? [] : ['provider' => $provider]));
        $response = $this->get($startUrl);
        if ($provider === 'autopay') {
            $response->assertOk()->assertViewIs('site.autopay-redirect');
        } else {
            $response->assertRedirect();
        }

        $payment = $order->payments()->firstOrFail();
        $before = [
            $order->fresh()->getAttributes(), $payment->getAttributes(),
            $order->registrations()->firstOrFail()->getAttributes(),
            $order->registrations()->firstOrFail()->entries()->firstOrFail()->getAttributes(),
        ];
        $returnUrl = route('payments.return', $order);
        if ($provider !== 'autopay') {
            $request = Http::recorded()[0][0];
            $returnUrl = $request[$provider === 'przelewy24' ? 'urlReturn' : 'continueUrl'];
        }

        $this->get($returnUrl)->assertOk()->assertViewHas('orderUrl', $url);
        $this->get($returnUrl)->assertOk();
        // A return in a browser without the original authorization stays generic.
        $this->withSession(['order_access_urls' => []])->get($returnUrl)
            ->assertOk()->assertDontSee('signature=')->assertDontSee($order->payer_email);
        $this->assertSame($before, [
            $order->fresh()->getAttributes(), $payment->fresh()->getAttributes(),
            $order->registrations()->firstOrFail()->getAttributes(),
            $order->registrations()->firstOrFail()->entries()->firstOrFail()->getAttributes(),
        ]);
        $this->assertDatabaseCount('payment_events', 0);
        Mail::assertNothingQueued();
    }
}
