<?php

namespace App\Services;

use App\Models\CompetitionEntry;
use App\Models\Event;
use App\Models\Payment;
use App\Models\RegistrationOrder;
use App\Models\WaitlistEntry;
use Illuminate\Support\Facades\DB;

class EventStatsService
{
    public function forEvent(Event $event): array
    {
        $event->loadMissing('competitions');
        $now = now();
        $entries = CompetitionEntry::query()
            ->whereIn('competition_id', $event->competitions->pluck('id'))
            ->join('registrations', 'registrations.id', '=', 'competition_entries.registration_id')
            ->join('orders', 'orders.id', '=', 'registrations.order_id')
            ->selectRaw('competition_entries.competition_id,
                SUM(CASE WHEN competition_entries.status = ? THEN 1 ELSE 0 END) AS confirmed,
                SUM(CASE WHEN competition_entries.status = ? AND competition_entries.hold_expires_at > ? THEN 1 ELSE 0 END) AS held,
                SUM(CASE WHEN competition_entries.status = ? THEN 1 ELSE 0 END) AS cancelled,
                SUM(CASE WHEN competition_entries.status = ? AND orders.status = ? THEN competition_entries.price_minor ELSE 0 END) AS paid_minor,
                SUM(CASE WHEN competition_entries.status = ? AND competition_entries.hold_expires_at > ? THEN competition_entries.price_minor ELSE 0 END) AS pending_minor,
                SUM(competition_entries.refund_due_minor) AS refund_minor',
                ['confirmed', 'held', $now, 'cancelled', 'confirmed', 'paid', 'held', $now])
            ->groupBy('competition_entries.competition_id')
            ->get()->keyBy('competition_id');

        $waitlist = WaitlistEntry::where('event_id', $event->id)->whereIn('status', ['waiting', 'offered'])
            ->select('competition_id', 'status', DB::raw('COUNT(*) AS c'))->groupBy('competition_id', 'status')->get()
            ->groupBy('competition_id')->map(fn ($rows) => $rows->pluck('c', 'status'));

        $competitions = $event->competitions->map(function ($competition) use ($entries, $waitlist) {
            $row = $entries->get($competition->id);
            $confirmed = (int) ($row->confirmed ?? 0);
            $held = (int) ($row->held ?? 0);

            return [
                'competition' => $competition,
                'confirmed' => $confirmed, 'held' => $held, 'cancelled' => (int) ($row->cancelled ?? 0),
                'free' => $competition->capacity === null ? null : max(0, $competition->capacity - $confirmed - $held),
                'fill' => $competition->capacity ? min(100, (int) round(100 * ($confirmed + $held) / $competition->capacity)) : null,
                'paid_minor' => (int) ($row->paid_minor ?? 0), 'pending_minor' => (int) ($row->pending_minor ?? 0),
                'refund_minor' => (int) ($row->refund_minor ?? 0),
                'waiting' => (int) ($waitlist->get($competition->id)['waiting'] ?? 0),
                'offered' => (int) ($waitlist->get($competition->id)['offered'] ?? 0),
            ];
        });

        $orders = RegistrationOrder::where('event_id', $event->id)
            ->select('status', DB::raw('COUNT(*) AS c'), DB::raw('SUM(total_minor) AS total'))
            ->groupBy('status')->get()->keyBy('status');

        $payments = Payment::whereHas('order', fn ($q) => $q->where('event_id', $event->id))
            ->select('provider', 'status', DB::raw('COUNT(*) AS c'), DB::raw('SUM(amount_minor) AS total'))
            ->groupBy('provider', 'status')->get();

        $daily = RegistrationOrder::where('event_id', $event->id)
            ->selectRaw('DATE(created_at) AS day, COUNT(*) AS c')
            ->groupBy('day')->orderBy('day')->get()
            ->map(fn ($r) => ['day' => (string) $r->day, 'count' => (int) $r->c]);

        return [
            'competitions' => $competitions,
            'orders' => $orders,
            'payments' => $payments,
            'daily' => $daily,
            'daily_max' => max(1, (int) $daily->max('count')),
            'participants' => $event->registrations()->whereIn('status', ['pending', 'confirmed'])->count(),
            'totals' => [
                'paid_minor' => (int) $competitions->sum('paid_minor'),
                'pending_minor' => (int) $competitions->sum('pending_minor'),
                'refund_minor' => (int) $competitions->sum('refund_minor'),
                'confirmed' => (int) $competitions->sum('confirmed'),
                'held' => (int) $competitions->sum('held'),
            ],
        ];
    }
}
