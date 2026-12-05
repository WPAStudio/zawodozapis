<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Competition;
use App\Models\CompetitionEntry;
use App\Models\Event;
use App\Models\FormAnswer;
use App\Services\CsvWriter;
use App\Services\EventStatsService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EventReportController extends Controller
{
    public function stats(Event $event, EventStatsService $stats): View
    {
        return view('admin.events.stats', ['event' => $event, 'stats' => $stats->forEvent($event)]);
    }

    public function startList(Request $request, Event $event): View
    {
        return view('admin.events.start-list', [
            'event' => $event,
            'groups' => $this->entries($event, $request->boolean('pending')),
            'withPending' => $request->boolean('pending'),
            'licenses' => $this->licenses($event),
        ]);
    }

    public function startListCsv(Request $request, Event $event): StreamedResponse
    {
        $groups = $this->entries($event, $request->boolean('pending'));
        $licenses = $this->licenses($event);
        $rows = (function () use ($groups, $licenses) {
            foreach ($groups as $group) {
                foreach ($group['entries'] as $i => $entry) {
                    $r = $entry->registration;
                    yield [$group['competition']->name, $i + 1, $entry->startSlot?->starts_at?->format('Y-m-d H:i'), $r->last_name, $r->first_name, $r->club_name, $licenses[$r->id] ?? '', $entry->statusLabel()];
                }
            }
        })();

        return CsvWriter::download("lista-startowa-{$event->slug}.csv", ['Konkurencja', 'Lp.', 'Godzina startu', 'Nazwisko', 'Imię', 'Klub', 'Licencja PZSS', 'Status'], $rows);
    }

    /** @return Collection<int, array{competition: Competition, entries: Collection}> */
    private function entries(Event $event, bool $withPending): Collection
    {
        $statuses = $withPending ? ['confirmed', 'held'] : ['confirmed'];
        $entries = CompetitionEntry::with(['registration', 'startSlot'])
            ->whereIn('competition_id', $event->competitions()->pluck('id'))
            ->whereIn('status', $statuses)
            ->where(fn ($q) => $q->where('status', 'confirmed')->orWhere('hold_expires_at', '>', now()))
            ->get()
            ->sortBy(fn ($e) => [$e->startSlot?->starts_at?->timestamp ?? PHP_INT_MAX, mb_strtolower($e->registration->last_name), mb_strtolower($e->registration->first_name)])
            ->groupBy('competition_id');

        return $event->competitions->map(fn ($c) => ['competition' => $c, 'entries' => ($entries->get($c->id) ?? collect())->values()]);
    }

    private function licenses(Event $event): array
    {
        return FormAnswer::where('event_id', $event->id)->where('field_key', 'pzss_license')->whereNotNull('registration_id')
            ->pluck('value', 'registration_id')->all();
    }
}
