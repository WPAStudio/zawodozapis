<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\WaitlistEntry;
use App\Services\WaitlistService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WaitlistController extends Controller
{
    public function index(Request $request, Event $event): View
    {
        $active = ! $request->boolean('all');
        $entries = WaitlistEntry::with(['competition', 'order'])->where('event_id', $event->id)
            ->when($active, fn ($q) => $q->whereIn('status', ['waiting', 'offered']))
            ->orderBy('competition_id')->orderBy('id')->get()->groupBy('competition_id');

        return view('admin.events.waitlist', [
            'event' => $event->load('competitions'),
            'entries' => $entries,
            'showAll' => ! $active,
        ]);
    }

    public function process(Event $event, WaitlistService $waitlist): RedirectResponse
    {
        $offered = 0;
        foreach ($event->competitions()->where('waitlist_enabled', true)->get() as $competition) {
            $offered += $waitlist->process($competition);
        }

        return back()->with('success', $offered ? "Wysłano oferty miejsc: {$offered}." : 'Brak wolnych miejsc do zaoferowania.');
    }

    public function remove(Request $request, WaitlistEntry $entry, WaitlistService $waitlist): RedirectResponse
    {
        $waitlist->remove($entry);

        return back()->with('success', "Usunięto {$entry->first_name} {$entry->last_name} z listy rezerwowej.");
    }
}
