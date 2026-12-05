<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Competition;
use App\Models\Registration;
use App\Models\RegistrationChangeLog;
use App\Models\Event;
use App\Services\CsvWriter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function index(Request $request): View
    {
        $query = $this->filtered($request)->with(['order.event', 'entries.competition', 'answers']);
        return view('admin.registrations.index', ['registrations' => $query->paginate(30)->withQueryString(), 'competitions' => Competition::with('event:id,name')->orderBy('name')->get(), 'events' => Event::orderByDesc('starts_at')->get(['id', 'name'])]);
    }

    private function filtered(Request $request): Builder
    {
        $query = Registration::query()->latest();
        if ($request->filled('search')) { $term = '%'.$request->string('search').'%'; $query->where(fn ($q) => $q->where('first_name', 'like', $term)->orWhere('last_name', 'like', $term)->orWhere('club_name', 'like', $term)); }
        if ($request->filled('status')) $query->where('status', $request->string('status'));
        if ($request->filled('event')) $query->where('event_id', $request->integer('event'));
        if ($request->filled('competition')) $query->whereHas('entries', fn ($q) => $q->where('competition_id', $request->integer('competition')));
        return $query;
    }

    public function show(Registration $registration): View
    {
        $registration->load(['order.event', 'entries.competition', 'entries.startSlot', 'answers', 'changeLogs']);
        return view('admin.registrations.show', compact('registration'));
    }

    public function edit(Registration $registration): View
    {
        $registration->load(['order.event', 'answers']);
        return view('admin.registrations.edit', compact('registration'));
    }

    public function update(Request $request, Registration $registration): Response|\Illuminate\Http\RedirectResponse
    {
        $data = $request->validate(['first_name' => ['required', 'string', 'max:100'], 'last_name' => ['required', 'string', 'max:100'], 'club_name' => ['nullable', 'string', 'max:255'], 'answers' => ['nullable', 'array'], 'answers.*' => ['nullable', 'string', 'max:10000']]);
        $before = $registration->only(['first_name', 'last_name', 'club_name']);
        $registration->update($data);
        foreach ($data['answers'] ?? [] as $id => $value) $registration->answers()->whereKey($id)->update(['value' => $value]);
        $after = $registration->fresh()->only(['first_name', 'last_name', 'club_name']);
        $changes = [];
        foreach ($after as $key => $value) if ($before[$key] !== $value) $changes[$key] = ['before' => $before[$key], 'after' => $value];
        if ($changes || ! empty($data['answers'])) RegistrationChangeLog::create(['registration_id' => $registration->id, 'user_id' => auth()->id(), 'changes' => $changes + ['answers' => array_keys($data['answers'] ?? [])], 'created_at' => now()]);
        return redirect()->route('admin.registrations.show', $registration)->with('success', 'Zapisano dane zawodnika.');
    }

    public function export(Request $request): StreamedResponse
    {
        $registrations = $this->filtered($request)->with(['order.event', 'entries.competition', 'entries.startSlot', 'answers'])->get();
        $answerKeys = $registrations->flatMap(fn ($r) => $r->answers->where('scope', 'participant')->pluck('field_label', 'field_key'))->unique()->all();
        $header = array_merge(['ID', 'Wydarzenie', 'Imię', 'Nazwisko', 'Klub', 'Konkurencje (godzina)', 'Status zawodnika', 'Status zamówienia', 'Płatnik', 'E-mail płatnika', 'Telefon', 'Data'], array_values($answerKeys));
        $rows = $registrations->map(function ($r) use ($answerKeys) {
            $answers = $r->answers->where('scope', 'participant')->pluck('value', 'field_key');
            $entries = $r->entries->map(fn ($e) => $e->competition->name.($e->startSlot ? ' ('.$e->startSlot->starts_at->format('H:i').')' : '').($e->status !== 'confirmed' ? ' ['.$e->statusLabel().']' : ''))->implode(', ');
            return array_merge([$r->id, $r->order->event->name, $r->first_name, $r->last_name, $r->club_name, $entries, $r->statusLabel(), $r->order->statusLabel(), $r->order->payer_name, $r->order->payer_email, $r->order->payer_phone, $r->created_at->format('Y-m-d H:i')],
                array_map(fn ($key) => $answers[$key] ?? '', array_keys($answerKeys)));
        });
        return CsvWriter::download('zgloszenia-'.now()->format('Ymd-Hi').'.csv', $header, $rows);
    }
}
