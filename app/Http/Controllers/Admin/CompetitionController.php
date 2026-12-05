<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CompetitionRequest;
use App\Models\Competition;
use App\Models\Event;
use App\Models\StartSlot;
use App\Services\WaitlistService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CompetitionController extends Controller
{
    public function index(Event $event): View
    {
        return view('admin.competitions.index', [
            'event' => $event,
            'competitions' => $event->competitions()->get(),
        ]);
    }

    public function store(CompetitionRequest $request, Event $event): RedirectResponse
    {
        $event->competitions()->create($request->converted());

        return back()->with('success', 'Dodano konkurencję.');
    }

    public function update(CompetitionRequest $request, Event $event, Competition $competition): RedirectResponse
    {
        abort_unless($competition->event_id === $event->id, 404);
        $data = $request->converted();
        DB::transaction(function () use ($competition, $data) {
            $locked = Competition::whereKey($competition->id)->lockForUpdate()->firstOrFail();
            if (($data['capacity'] ?? null) !== null && $data['capacity'] < $locked->occupiedForUpdate()) {
                throw ValidationException::withMessages(['capacity' => 'Limit nie może być mniejszy niż zajęte miejsca.']);
            }
            $locked->update($data);
            // A higher limit or a newly enabled list may free places for people waiting.
            app(WaitlistService::class)->processAfterCommit($locked);
        }, 3);

        return back()->with('success', 'Konkurencja zaktualizowana.');
    }

    public function duplicate(Event $event, Competition $competition): RedirectResponse
    {
        abort_unless($competition->event_id === $event->id, 404);
        $copy = $competition->replicate();
        $copy->name .= ' – kopia';
        $copy->code .= '-COPY';
        $copy->is_active = false;
        $copy->save();

        return back()->with('success', 'Skopiowano konkurencję.');
    }

    public function toggle(Event $event, Competition $competition): RedirectResponse
    {
        abort_unless($competition->event_id === $event->id, 404);
        $competition->update(['is_active' => ! $competition->is_active]);

        return back()->with('success', $competition->is_active ? 'Konkurencja aktywowana.' : 'Konkurencja dezaktywowana.');
    }

    public function slots(Event $event, Competition $competition): View
    {
        abort_unless($competition->event_id === $event->id, 404);

        return view('admin.competitions.slots', compact('event', 'competition'));
    }

    public function generateSlots(Request $request, Event $event, Competition $competition): RedirectResponse
    {
        abort_unless($competition->event_id === $event->id, 404);
        $data = $request->validate(['date' => ['required', 'date_format:Y-m-d'], 'starts_at' => ['required', 'date_format:H:i'], 'ends_at' => ['required', 'date_format:H:i'], 'duration' => ['required', 'integer', 'min:1', 'max:1440'], 'capacity' => ['required', 'integer', 'min:1', 'max:100000']]);
        $dayStart = Carbon::createFromFormat('Y-m-d H:i', $data['date'].' '.$data['starts_at']);
        $dayEnd = Carbon::createFromFormat('Y-m-d H:i', $data['date'].' '.$data['ends_at']);
        abort_if($dayEnd->lessThanOrEqualTo($dayStart), 422, 'Koniec musi nastąpić po początku.');
        abort_if($dayStart->lt($event->starts_at) || $dayEnd->gt($event->ends_at), 422, 'Slot musi mieścić się w terminie zawodów.');
        $created = 0;
        for ($cursor = $dayStart->copy(); $cursor->copy()->addMinutes($data['duration'])->lte($dayEnd); $cursor->addMinutes($data['duration'])) {
            $slotEnd = $cursor->copy()->addMinutes($data['duration']);
            $slot = StartSlot::firstOrCreate(['competition_id' => $competition->id, 'starts_at' => $cursor, 'ends_at' => $slotEnd], ['capacity' => $data['capacity'], 'is_active' => true]);
            if ($slot->wasRecentlyCreated) {
                $created++;
            }
        }

        return back()->with('success', "Wygenerowano {$created} nowych slotów. Duplikaty pominięto.");
    }

    public function updateSlot(Request $request, Event $event, Competition $competition, StartSlot $slot): RedirectResponse
    {
        abort_unless($competition->event_id === $event->id && $slot->competition_id === $competition->id, 404);
        $data = $request->validate(['capacity' => ['required', 'integer', 'min:1', 'max:100000'], 'is_active' => ['nullable', 'boolean']]);
        DB::transaction(function () use ($slot, $data, $request) {
            $locked = StartSlot::whereKey($slot->id)->lockForUpdate()->firstOrFail();
            abort_if($data['capacity'] < $locked->occupiedForUpdate(), 422, 'Limit nie może być mniejszy niż liczba zajętych miejsc.');
            $locked->update(['capacity' => $data['capacity'], 'is_active' => $request->boolean('is_active')]);
        }, 3);

        return back()->with('success', 'Zapisano slot.');
    }
}
