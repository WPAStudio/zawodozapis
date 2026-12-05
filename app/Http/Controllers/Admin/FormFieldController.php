<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FormFieldRequest;
use App\Models\Event;
use App\Models\FormField;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Http\Request;

class FormFieldController extends Controller
{
    public function index(Event $event): View
    {
        $event->formFields()->firstOrCreate(['scope' => 'participant', 'key' => 'pzss_license'], ['label' => 'Numer licencji PZSS', 'type' => 'text', 'is_system' => true, 'sort_order' => 30]);
        return view('admin/form-fields/index', ['event' => $event, 'fields' => $event->formFields()->with('options')->get(), 'types' => ['text' => 'Tekst', 'textarea' => 'Tekst wieloliniowy', 'number' => 'Liczba', 'email' => 'E-mail', 'phone' => 'Telefon', 'date' => 'Data', 'select' => 'Lista rozwijana', 'radio' => 'Jednokrotny wybór', 'checkbox' => 'Checkbox', 'multiselect' => 'Wielokrotny wybór']]);
    }

    public function store(FormFieldRequest $request, Event $event): RedirectResponse
    {
        $field = $event->formFields()->create($this->payload($request));
        $this->options($field, $request->input('options'));
        return back()->with('success', 'Dodano pole formularza.');
    }

    public function update(FormFieldRequest $request, Event $event, FormField $field): RedirectResponse
    {
        abort_unless($field->event_id === $event->id, 404);
        $field->update($this->payload($request));
        $field->options()->delete(); $this->options($field, $request->input('options'));
        return back()->with('success', 'Zapisano pole formularza.');
    }

    public function toggle(Event $event, FormField $field): RedirectResponse
    {
        abort_unless($field->event_id === $event->id, 404);
        if ($field->is_system) return back()->withErrors(['field' => 'Pola systemowego nie można wyłączyć.']);
        $field->update(['is_active' => ! $field->is_active]);
        return back()->with('success', 'Zmieniono aktywność pola.');
    }

    public function copyFrom(Request $request, Event $event): RedirectResponse
    {
        $data = $request->validate(['source_event_id' => ['required', 'integer', 'exists:events,id', 'different:'.$event->id]]);
        $source = Event::with('formFields.options')->findOrFail($data['source_event_id']);
        foreach ($source->formFields as $field) {
            if ($field->is_system || $event->formFields()->where('scope', $field->scope)->where('key', $field->key)->exists()) continue;
            $copy = $field->replicate(); $copy->event_id = $event->id; $copy->save();
            foreach ($field->options as $option) { $new = $option->replicate(); $new->form_field_id = $copy->id; $new->save(); }
        }
        return back()->with('success', 'Skopiowano konfigurację formularza.');
    }

    private function payload(FormFieldRequest $request): array
    {
        $data = $request->validated();
        $data['validation_rules'] = array_filter(['min' => $data['min'] ?? null, 'max' => $data['max'] ?? null, 'min_length' => $data['min_length'] ?? null, 'max_length' => $data['max_length'] ?? null], fn ($v) => $v !== null && $v !== '');
        foreach (['min', 'max', 'min_length', 'max_length', 'options'] as $key) unset($data[$key]);
        $data['is_required'] = $request->boolean('is_required'); $data['is_active'] = $request->boolean('is_active');
        return $data;
    }

    private function options(FormField $field, ?string $text): void
    {
        if (! in_array($field->type, ['select', 'radio', 'multiselect', 'checkbox'], true)) return;
        foreach (preg_split('/\r?\n/', trim((string) $text)) as $i => $line) {
            $line = trim($line); if ($line === '') continue;
            [$value, $label] = array_pad(explode('|', $line, 2), 2, $line);
            $field->options()->create(['value' => trim($value), 'label' => trim($label), 'sort_order' => $i]);
        }
    }
}
