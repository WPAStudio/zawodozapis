<?php

namespace Tests\Feature;

use App\Mail\WaitlistMail;
use App\Models\Competition;
use App\Models\Event;
use App\Models\RegistrationOrder;
use App\Models\User;
use App\Models\WaitlistEntry;
use App\Services\LegalDocumentService;
use App\Services\RegistrationService;
use App\Services\WaitlistService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class WaitlistTest extends TestCase
{
    use RefreshDatabase;

    private Event $event;

    private Competition $competition;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->event = Event::create(['name' => 'Grand Prix', 'slug' => 'gp', 'starts_at' => now()->addDays(14), 'ends_at' => now()->addDays(14)->addHours(8), 'status' => 'published', 'registration_enabled' => true]);
        $this->competition = $this->event->competitions()->create(['name' => 'Karabin', 'code' => 'K', 'price_minor' => 4000, 'capacity' => 1, 'is_active' => true, 'waitlist_enabled' => true]);
    }

    private function register(string $last = 'Pierwszy'): RegistrationOrder
    {
        return app(RegistrationService::class)->createManualOrder($this->event, [
            'payer_name' => 'Płatnik', 'payer_email' => strtolower($last).'@example.com',
            'participants' => [['first_name' => 'Jan', 'last_name' => $last, 'competitions' => [$this->competition->id]]],
        ]);
    }

    private function join(string $first = 'Ewa', string $email = 'ewa@example.com'): TestResponse
    {
        return $this->post(route('waitlist.store', ['gp', $this->competition]), ['first_name' => $first, 'last_name' => 'Rezerwowa', 'email' => $email]);
    }

    public function test_cannot_join_while_places_are_free_or_when_list_is_disabled(): void
    {
        $this->join()->assertSessionHasErrors('waitlist');
        $this->register();
        $this->competition->update(['waitlist_enabled' => false]);
        $this->join()->assertSessionHasErrors('waitlist');
        $this->assertSame(0, WaitlistEntry::count());
    }

    public function test_join_full_competition_with_queue_positions_and_duplicate_protection(): void
    {
        $order = $this->register();
        $this->get(route('events.show', 'gp'))->assertSee('Zapisz się na listę rezerwową')->assertSee('brak miejsc');

        $this->join()->assertRedirect();
        $this->join('Anna', 'anna@example.com')->assertRedirect();
        $this->join('EWA', 'EWA@example.com')->assertSessionHasErrors('waitlist');

        [$ewa, $anna] = WaitlistEntry::orderBy('id')->get()->all();
        $this->assertSame(1, $ewa->position());
        $this->assertSame(2, $anna->position());
        Mail::assertQueued(WaitlistMail::class, fn ($m) => $m->kind === 'joined' && $m->hasTo('ewa@example.com'));
        $this->assertSame('pending_payment', $order->fresh()->status);
    }

    public function test_privacy_policy_must_be_accepted_when_published(): void
    {
        $this->register();
        $admin = User::factory()->create();
        $service = app(LegalDocumentService::class);
        $doc = $service->createDraft(['type' => 'privacy', 'title' => 'Polityka', 'body' => 'Treść', 'is_required' => true], $admin);
        $service->publish($doc);
        $this->join()->assertSessionHasErrors('accept_privacy');
        $this->post(route('waitlist.store', ['gp', $this->competition]), ['first_name' => 'Ewa', 'last_name' => 'R', 'email' => 'e@example.com', 'accept_privacy' => '1'])->assertRedirect();
        $this->assertSame($doc->id, WaitlistEntry::first()->privacy_document_id);
    }

    public function test_freed_place_is_offered_to_first_person_and_reserved_for_them(): void
    {
        $order = $this->register();
        $this->join();
        $this->join('Anna', 'anna@example.com');

        app(RegistrationService::class)->cancelPending($order, null, 'Rezygnacja');

        [$ewa, $anna] = WaitlistEntry::orderBy('id')->get()->all();
        $this->assertSame('offered', $ewa->status);
        $this->assertEqualsWithDelta(now()->addHours(24)->timestamp, $ewa->offer_expires_at->timestamp, 5);
        $this->assertSame('waiting', $anna->status);
        Mail::assertQueued(WaitlistMail::class, fn ($m) => $m->kind === 'offered' && $m->hasTo('ewa@example.com'));

        // The reserved place cannot be taken through the normal form.
        $this->assertSame(1, $this->competition->fresh()->occupied());
        $this->expectException(ValidationException::class);
        $this->register('Intruz');
    }

    public function test_offer_is_accepted_through_signed_link_despite_full_competition(): void
    {
        $order = $this->register();
        $this->join();
        app(RegistrationService::class)->cancelPending($order, null, 'Rezygnacja');
        $entry = WaitlistEntry::firstOrFail();

        $this->get(route('waitlist.show', $entry))->assertForbidden();
        $this->get($entry->signedUrl())->assertOk()->assertSee('Zwolniło się miejsce')->assertSee('Przyjmuję miejsce');

        $this->post($entry->signedUrl('waitlist.accept'), ['payer_name' => 'Ewa Rezerwowa', 'accept_terms' => '1'])->assertRedirect();

        $entry->refresh();
        $this->assertSame('accepted', $entry->status);
        $newOrder = $entry->order;
        $this->assertSame('pending_payment', $newOrder->status);
        $this->assertSame(4000, $newOrder->total_minor);
        $this->assertSame('ewa@example.com', $newOrder->payer_email);
        $this->assertSame('Rezerwowa', $newOrder->registrations()->value('last_name'));
        $this->assertSame(1, $this->competition->fresh()->occupied());

        // Second use of the same offer is refused.
        $this->post($entry->signedUrl('waitlist.accept'), ['payer_name' => 'Ewa', 'accept_terms' => '1'])->assertSessionHasErrors('waitlist');
        $this->assertSame(2, RegistrationOrder::count());
    }

    public function test_expired_offer_moves_to_next_person(): void
    {
        $order = $this->register();
        $this->join();
        $this->join('Anna', 'anna@example.com');
        app(RegistrationService::class)->cancelPending($order, null, 'Rezygnacja');
        $ewa = WaitlistEntry::orderBy('id')->firstOrFail();

        $this->travel(25)->hours();
        app(WaitlistService::class)->process();

        [$ewa, $anna] = WaitlistEntry::orderBy('id')->get()->all();
        $this->assertSame('expired', $ewa->status);
        $this->assertSame('offered', $anna->status);
        Mail::assertQueued(WaitlistMail::class, fn ($m) => $m->kind === 'expired' && $m->hasTo('ewa@example.com'));

        $this->post($ewa->signedUrl('waitlist.accept'), ['payer_name' => 'Ewa', 'accept_terms' => '1'])->assertSessionHasErrors('waitlist');
    }

    public function test_withdrawing_an_offer_passes_the_place_on(): void
    {
        $order = $this->register();
        $this->join();
        $this->join('Anna', 'anna@example.com');
        app(RegistrationService::class)->cancelPending($order, null, 'Rezygnacja');
        $ewa = WaitlistEntry::orderBy('id')->firstOrFail();

        $this->post($ewa->signedUrl('waitlist.withdraw'))->assertRedirect();
        $this->assertSame('withdrawn', $ewa->fresh()->status);
        $this->assertSame('offered', WaitlistEntry::where('first_name', 'Anna')->value('status'));
    }

    public function test_offer_deadline_never_exceeds_registration_close(): void
    {
        $this->event->update(['registration_closes_at' => now()->addHours(3)]);
        $order = $this->register();
        $this->join();
        app(RegistrationService::class)->cancelPending($order, null, 'x');
        $this->assertEqualsWithDelta(now()->addHours(3)->timestamp, WaitlistEntry::first()->offer_expires_at->timestamp, 5);
    }

    public function test_cancelled_paid_start_and_capacity_increase_trigger_offers(): void
    {
        $admin = User::factory()->create();
        $order = $this->register();
        app(RegistrationService::class)->confirmManual($order, $admin->id);
        $this->join();
        $this->join('Anna', 'anna@example.com');

        $entry = $order->registrations()->first()->entries()->first();
        app(RegistrationService::class)->cancelEntry($entry, $admin->id, 'Kontuzja');
        $this->assertSame(['offered', 'waiting'], WaitlistEntry::orderBy('id')->pluck('status')->all());

        $this->actingAs($admin)->patch(route('admin.competitions.update', [$this->event, $this->competition]), [
            'name' => 'Karabin', 'code' => 'K', 'price_pln' => '40.00', 'capacity' => 2, 'is_active' => '1', 'waitlist_enabled' => '1',
        ])->assertSessionHasNoErrors();
        $this->assertSame(['offered', 'offered'], WaitlistEntry::orderBy('id')->pluck('status')->all());
    }

    public function test_entries_close_after_event_and_get_anonymized_with_retention(): void
    {
        $this->register();
        $this->join();
        $this->event->update(['starts_at' => now()->subYears(3), 'ends_at' => now()->subYears(3)->addHours(4)]);
        app(WaitlistService::class)->process();
        $this->assertSame('expired', WaitlistEntry::first()->status);
        $this->artisan('zawodozapis:anonymize', ['--force' => true])->assertSuccessful();
        $this->assertNull(WaitlistEntry::first()->phone);
        $this->assertSame('Zanonimizowano', WaitlistEntry::first()->first_name);
    }

    public function test_staff_manages_waitlist_in_panel(): void
    {
        $staff = User::factory()->staff()->create();
        $order = $this->register();
        $this->join();
        $this->join('Anna', 'anna@example.com');
        $this->actingAs($staff)->get(route('admin.events.waitlist', $this->event))->assertOk()->assertSeeInOrder(['Ewa', 'Anna']);

        $ewa = WaitlistEntry::orderBy('id')->firstOrFail();
        $this->actingAs($staff)->post(route('admin.waitlist.remove', $ewa))->assertSessionHas('success');
        $this->assertSame('removed', $ewa->fresh()->status);

        app(RegistrationService::class)->cancelPending($order, null, 'x');
        $this->assertSame('offered', WaitlistEntry::where('first_name', 'Anna')->value('status'));
        $this->actingAs($staff)->get(route('admin.events.stats', $this->event))->assertOk()->assertSee('oferta');
    }
}
