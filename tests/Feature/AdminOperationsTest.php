<?php

namespace Tests\Feature;

use App\Mail\OrderLinksMail;
use App\Mail\OrderStatusMail;
use App\Models\Competition;
use App\Models\CompetitionEntry;
use App\Models\Event;
use App\Models\Payment;
use App\Models\RegistrationOrder;
use App\Models\User;
use App\Services\CsvWriter;
use App\Services\RegistrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminOperationsTest extends TestCase
{
    use RefreshDatabase;

    private Event $event;

    private Competition $rifle;

    private Competition $pistol;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->staff = User::factory()->staff()->create();
        $this->event = Event::create(['name' => 'Memoriał', 'slug' => 'memorial', 'starts_at' => now()->addDays(7), 'ends_at' => now()->addDays(7)->addHours(8), 'status' => 'published', 'registration_enabled' => true]);
        $this->rifle = $this->event->competitions()->create(['name' => 'Karabin', 'code' => 'K', 'price_minor' => 5000, 'capacity' => 2, 'is_active' => true]);
        $this->pistol = $this->event->competitions()->create(['name' => 'Pistolet', 'code' => 'P', 'price_minor' => 3000, 'capacity' => 5, 'is_active' => true]);
    }

    private function order(): RegistrationOrder
    {
        return app(RegistrationService::class)->createManualOrder($this->event, [
            'payer_name' => 'Jan', 'payer_email' => 'jan@example.com',
            'participants' => [
                ['first_name' => 'Jan', 'last_name' => 'Nowak', 'club_name' => '=HYPERLINK("x")', 'competitions' => [$this->rifle->id, $this->pistol->id]],
                ['first_name' => 'Ewa', 'last_name' => 'Adamska', 'competitions' => [$this->rifle->id]],
            ],
        ]);
    }

    private function entry(RegistrationOrder $order, string $last, Competition $competition): CompetitionEntry
    {
        return CompetitionEntry::whereHas('registration', fn ($q) => $q->where('order_id', $order->id)->where('last_name', $last))->where('competition_id', $competition->id)->firstOrFail();
    }

    public function test_cancel_entry_in_pending_order_reduces_amount_and_frees_place(): void
    {
        $order = $this->order();
        $this->assertSame(13000, $order->total_minor);
        $this->assertSame(2, $this->rifle->occupied());

        $entry = $this->entry($order, 'Adamska', $this->rifle);
        $this->actingAs($this->staff)->post(route('admin.orders.entries.cancel', [$order, $entry]), ['reason' => 'Rezygnacja'])->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertSame(8000, $order->total_minor);
        $this->assertSame('pending_payment', $order->status);
        $this->assertSame(1, $this->rifle->occupied());
        $this->assertSame('cancelled', $order->registrations()->where('last_name', 'Adamska')->value('status'));
        $this->assertSame('cancelled', $entry->fresh()->status);

        // Confirming the payment must not revive the cancelled participant.
        app(RegistrationService::class)->confirmManual($order, $this->staff->id);
        $this->assertSame('cancelled', $order->registrations()->where('last_name', 'Adamska')->value('status'));
        $this->assertSame('cancelled', $entry->fresh()->status);
    }

    public function test_cancel_all_entries_cancels_pending_order(): void
    {
        $order = $this->order();
        foreach (CompetitionEntry::whereIn('registration_id', $order->registrations()->pluck('id'))->get() as $entry) {
            app(RegistrationService::class)->cancelEntry($entry, $this->staff->id, 'Test');
        }
        $order->refresh();
        $this->assertSame('cancelled', $order->status);
        $this->assertSame(0, $order->total_minor);
    }

    public function test_cancel_entry_in_paid_order_records_refund(): void
    {
        $order = $this->order();
        app(RegistrationService::class)->confirmManual($order, $this->staff->id);
        $entry = $this->entry($order, 'Nowak', $this->pistol);
        $this->actingAs($this->staff)->post(route('admin.orders.entries.cancel', [$order, $entry]), ['reason' => 'Kontuzja'])->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertSame('paid', $order->status);
        $this->assertSame(13000, $order->total_minor);
        $this->assertSame(3000, $entry->fresh()->refund_due_minor);
        $this->assertSame(0, $this->pistol->occupied());
        $this->assertSame('confirmed', $order->registrations()->where('last_name', 'Nowak')->value('status'));

        $this->actingAs($this->staff)->post(route('admin.orders.entries.cancel', [$order, $entry]), ['reason' => 'Ponownie'])->assertSessionHasErrors('entry');
    }

    public function test_cancel_entry_is_blocked_while_online_payment_is_running(): void
    {
        $order = $this->order();
        Payment::create(['order_id' => $order->id, 'provider' => 'przelewy24', 'session_id' => 's1', 'amount_minor' => 13000, 'currency' => 'PLN', 'status' => 'initiated']);
        $entry = $this->entry($order, 'Adamska', $this->rifle);
        $this->actingAs($this->staff)->post(route('admin.orders.entries.cancel', [$order, $entry]), ['reason' => 'x'])->assertSessionHasErrors('entry');
        $this->assertSame(13000, $order->fresh()->total_minor);
    }

    public function test_entry_must_belong_to_order(): void
    {
        $this->rifle->update(['capacity' => 10]);
        $order = $this->order();
        $other = $this->order();
        $foreign = $this->entry($other, 'Nowak', $this->pistol);
        $this->actingAs($this->staff)->post(route('admin.orders.entries.cancel', [$order, $foreign]), ['reason' => 'x'])->assertNotFound();
    }

    public function test_order_detail_and_resend_link(): void
    {
        $order = $this->order();
        $this->actingAs($this->staff)->get(route('admin.orders.show', $order))->assertOk()->assertSee('Adamska')->assertSee('Oczekuje na wpłatę');
        $this->actingAs($this->staff)->post(route('admin.orders.resend', $order))->assertSessionHas('success');
        Mail::assertQueued(OrderStatusMail::class);
        $this->assertTrue($order->statusHistory()->where('note', 'like', '%Ponownie wysłano%')->exists());
    }

    public function test_lost_link_form_does_not_reveal_whether_orders_exist(): void
    {
        $this->order();
        $a = $this->post(route('order-links.store'), ['email' => 'jan@example.com'])->getSession()->get('success');
        $b = $this->post(route('order-links.store'), ['email' => 'nikt@example.com'])->getSession()->get('success');
        $this->assertSame($a, $b);
        Mail::assertQueued(OrderLinksMail::class, 1);
        Mail::assertQueued(OrderLinksMail::class, fn ($m) => $m->hasTo('jan@example.com'));
    }

    public function test_stats_and_start_list(): void
    {
        $order = $this->order();
        app(RegistrationService::class)->confirmManual($order, $this->staff->id);
        $this->actingAs($this->staff)->get(route('admin.events.stats', $this->event))->assertOk()->assertSee('130,00 zł')->assertSee('100%');
        $this->actingAs($this->staff)->get(route('admin.events.start-list', $this->event))->assertOk()
            ->assertSeeInOrder(['Karabin', 'Adamska', 'Nowak', 'Pistolet', 'Nowak']);
        $csv = $this->actingAs($this->staff)->get(route('admin.events.start-list.csv', $this->event))->assertOk()->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }

    public function test_registration_export_respects_filters_and_escapes_formulas(): void
    {
        $this->order();
        $csv = $this->actingAs($this->staff)->get(route('admin.registrations.export', ['search' => 'Adamska']))->assertOk()->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('Adamska', $csv);
        $this->assertStringNotContainsString('Nowak', $csv);
        $this->assertSame("'=1+1", CsvWriter::cell('=1+1'));
        $this->assertSame("'-2", CsvWriter::cell('-2'));
        $this->assertSame('Kowalski', CsvWriter::cell('Kowalski'));
    }
}
