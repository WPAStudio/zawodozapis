<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Http\Requests\Admin\EventRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(): View
    {
        return view('admin.events.index', ['events' => Event::withCount(['orders', 'competitions'])->orderByDesc('starts_at')->paginate(20)]);
    }

    public function create(): View
    {
        return view('admin.events.form', ['event' => new Event()]);
    }

    public function store(EventRequest $request): RedirectResponse
    {
        $event = Event::create($request->validated());
        return redirect()->route('admin.competitions.index', $event)->with('success', 'Zawody utworzone. Dodaj konkurencje.');
    }

    public function edit(Event $event): View
    {
        return view('admin.events.form', compact('event'));
    }

    public function update(EventRequest $request, Event $event): RedirectResponse
    {
        $event->update($request->validated());
        return redirect()->route('admin.events.index')->with('success', 'Zapisano zmiany.');
    }

    public function publish(Event $event): RedirectResponse
    {
        if ($event->competitions()->where('is_active', true)->count() === 0) {
            return back()->withErrors(['event' => 'Dodaj co najmniej jedną aktywną konkurencję.']);
        }
        $event->update(['status' => 'published', 'registration_enabled' => true]);
        return back()->with('success', 'Zawody zostały opublikowane.');
    }

    public function unpublish(Event $event): RedirectResponse
    {
        $event->update(['status' => 'draft', 'registration_enabled' => false]);
        return back()->with('success', 'Zawody wycofano z publikacji.');
    }

    public function cancel(Event $event): RedirectResponse
    {
        $event->update(['status' => 'cancelled', 'registration_enabled' => false]);
        return back()->with('success', 'Zawody anulowano. Historia zgłoszeń została zachowana.');
    }

    public function copy(Event $event): RedirectResponse
    {
        $copy = $event->replicate(['status', 'registration_enabled']);
        $copy->name = $event->name . ' – kopia';
        $copy->short_name = $event->short_name ? $event->short_name . ' – kopia' : null;
        $copy->slug = Str::slug($copy->name);
        $suffix = 1;
        while (Event::where('slug', $copy->slug)->exists()) $copy->slug = Str::slug($event->name) . '-kopia-' . $suffix++;
        $copy->status = 'draft';
        $copy->registration_enabled = false;
        $copy->save();
        foreach ($event->competitions as $competition) {
            $new = $competition->replicate();
            $new->event_id = $copy->id;
            $new->save();
        }
        return redirect()->route('admin.events.edit', $copy)->with('success', 'Skopiowano zawody jako wersję roboczą.');
    }

    public function toggleRegistrations(Event $event): RedirectResponse
    {
        abort_unless($event->status === 'published', 409);
        $event->update(['registration_enabled' => ! $event->registration_enabled]);
        return back()->with('success', $event->registration_enabled ? 'Zapisy wznowione.' : 'Zapisy wstrzymane.');
    }

}
