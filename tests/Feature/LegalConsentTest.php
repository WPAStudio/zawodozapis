<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\Event;
use App\Models\LegalDocument;
use App\Models\OrderConsent;
use App\Models\RegistrationOrder;
use App\Models\User;
use App\Services\AnonymizationService;
use App\Services\LegalDocumentService;
use App\Services\RegistrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use LogicException;
use Tests\TestCase;

class LegalConsentTest extends TestCase
{
    use RefreshDatabase;

    private Event $event;

    private Competition $competition;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->admin = User::factory()->create();
        $this->event = Event::create(['name' => 'Puchar', 'slug' => 'puchar', 'starts_at' => now()->addDays(5), 'ends_at' => now()->addDays(5)->addHours(6), 'status' => 'published', 'registration_enabled' => true]);
        $this->competition = $this->event->competitions()->create(['name' => 'Pistolet', 'code' => 'P', 'price_minor' => 3000, 'capacity' => 10, 'is_active' => true]);
    }

    private function publish(string $type, bool $required = true, ?int $eventId = null, string $body = 'Treść dokumentu.'): LegalDocument
    {
        $service = app(LegalDocumentService::class);
        $doc = $service->createDraft(['type' => $type, 'event_id' => $eventId, 'title' => LegalDocument::TYPES[$type], 'body' => $body, 'is_required' => $required], $this->admin);
        $service->publish($doc);

        return $doc->fresh();
    }

    private function payload(array $consents = []): array
    {
        return ['payer_name' => 'Jan Kowalski', 'payer_email' => 'jan@example.com', 'accept_terms' => '1', 'consents' => $consents,
            'participants' => [['first_name' => 'Jan', 'last_name' => 'Kowalski', 'competitions' => [$this->competition->id]]]];
    }

    public function test_registration_without_published_documents_still_works(): void
    {
        $this->post(route('registrations.store', 'puchar'), $this->payload())->assertRedirect();
        $this->assertSame(1, RegistrationOrder::count());
        $this->assertSame(0, OrderConsent::count());
    }

    public function test_required_document_must_be_accepted(): void
    {
        $terms = $this->publish('terms');
        $this->get(route('events.show', 'puchar'))->assertSee("consents[{$terms->id}]", false);
        $this->post(route('registrations.store', 'puchar'), $this->payload())->assertSessionHasErrors("consents.{$terms->id}");
        $this->assertSame(0, RegistrationOrder::count());
    }

    public function test_acceptance_is_stored_as_immutable_snapshot_including_optional_refusal(): void
    {
        $terms = $this->publish('terms');
        $marketing = $this->publish('marketing', false);
        $eventRules = $this->publish('event_rules', true, $this->event->id);

        $this->post(route('registrations.store', 'puchar'), $this->payload([$terms->id => '1', $eventRules->id => '1']), ['REMOTE_ADDR' => '10.1.2.3'])->assertRedirect();

        $order = RegistrationOrder::firstOrFail();
        $consents = $order->consents()->get()->keyBy('legal_document_id');
        $this->assertCount(3, $consents);
        $this->assertTrue($consents[$terms->id]->accepted);
        $this->assertTrue($consents[$eventRules->id]->accepted);
        $this->assertFalse($consents[$marketing->id]->accepted);
        $this->assertSame($terms->contentHash(), $consents[$terms->id]->content_hash);
        $this->assertSame(1, $consents[$terms->id]->document_version);
    }

    public function test_stale_version_is_rejected_after_new_publication(): void
    {
        $v1 = $this->publish('terms', true, null, 'Wersja pierwsza.');
        $v2 = $this->publish('terms', true, null, 'Wersja druga.');
        $this->assertSame(2, $v2->version);
        $this->assertNotNull($v1->fresh()->superseded_at);

        $response = $this->post(route('registrations.store', 'puchar'), $this->payload([$v1->id => '1']));
        $response->assertSessionHasErrors("consents.{$v2->id}");
        $this->assertStringContainsString('zaktualizowany', session('errors')->first("consents.{$v2->id}"));
        $this->assertSame(0, RegistrationOrder::count());
    }

    public function test_published_document_cannot_be_modified_or_deleted(): void
    {
        $terms = $this->publish('terms');
        try {
            $terms->update(['body' => 'Zmieniona treść']);
            $this->fail('Expected immutability exception');
        } catch (LogicException) {
        }
        $this->expectException(LogicException::class);
        $terms->delete();
    }

    public function test_public_pages_show_current_and_archived_versions(): void
    {
        $this->publish('privacy', true, null, 'Stara klauzula.');
        $this->publish('privacy', true, null, 'Nowa klauzula RODO.');
        $this->get(route('legal.show', 'privacy'))->assertOk()->assertSee('Nowa klauzula RODO.');
        $this->get(route('legal.show', ['privacy', 1]))->assertOk()->assertSee('Stara klauzula.')->assertSee('archiwalna');
        $this->get(route('legal.show', 'unknown'))->assertNotFound();
    }

    public function test_only_admin_manages_documents(): void
    {
        $staff = User::factory()->staff()->create();
        $this->actingAs($staff)->get(route('admin.legal-documents.index'))->assertForbidden();
        $this->actingAs($this->admin)->post(route('admin.legal-documents.store'), ['type' => 'terms', 'title' => 'Regulamin', 'body' => 'Treść', 'is_required' => '1'])->assertRedirect();
        $doc = LegalDocument::firstOrFail();
        $this->assertNull($doc->published_at);
        $this->actingAs($this->admin)->post(route('admin.legal-documents.publish', $doc))->assertRedirect();
        $this->assertNotNull($doc->fresh()->published_at);
    }

    public function test_anonymization_keeps_financial_history_and_blocks_pending_orders(): void
    {
        $terms = $this->publish('terms');
        $this->post(route('registrations.store', 'puchar'), $this->payload([$terms->id => '1']))->assertRedirect();
        $order = RegistrationOrder::firstOrFail();

        $this->actingAs($this->admin)->post(route('admin.orders.anonymize', $order), ['confirm' => 'ANONIMIZUJ'])->assertSessionHasErrors('order');

        app(RegistrationService::class)->confirmManual($order, $this->admin->id);
        $this->actingAs($this->admin)->post(route('admin.orders.anonymize', $order), ['confirm' => 'ANONIMIZUJ'])->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertNotNull($order->anonymized_at);
        $this->assertSame('Zanonimizowano', $order->payer_name);
        $this->assertSame(3000, $order->total_minor);
        $this->assertSame('paid', $order->status);
        $this->assertSame('Zanonimizowano', $order->registrations()->first()->first_name);
        $this->assertNull($order->consents()->first()->ip_address);
        $this->assertSame($terms->contentHash(), $order->consents()->first()->content_hash);
    }

    public function test_retention_command_only_touches_old_settled_orders(): void
    {
        $this->post(route('registrations.store', 'puchar'), $this->payload())->assertRedirect();
        $order = RegistrationOrder::firstOrFail();
        app(RegistrationService::class)->confirmManual($order, $this->admin->id);

        $this->assertSame(0, app(AnonymizationService::class)->anonymizeEventsOlderThan(24));
        $this->event->update(['starts_at' => now()->subYears(3), 'ends_at' => now()->subYears(3)->addHours(5)]);
        $this->artisan('zawodozapis:anonymize', ['--force' => true])->assertSuccessful();
        $this->assertNotNull($order->fresh()->anonymized_at);
    }
}
