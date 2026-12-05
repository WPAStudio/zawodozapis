<?php

namespace App\Services;

use App\Models\Event;
use App\Models\FormAnswer;
use App\Models\FormField;
use App\Models\Registration;
use App\Models\RegistrationOrder;
use App\Models\CompetitionEntry;
use Illuminate\Validation\ValidationException;

class RegistrationFormService
{
    public function ensureSystemFields(Event $event): void
    {
        $event->formFields()->firstOrCreate(['scope' => 'participant', 'key' => 'pzss_license'], [
            'label' => 'Numer licencji PZSS', 'type' => 'text', 'help_text' => 'Opcjonalnie', 'is_system' => true, 'sort_order' => 30,
        ]);
    }

    public function fields(Event $event, string $scope): \Illuminate\Support\Collection
    {
        $this->ensureSystemFields($event);
        return $event->formFields()->with('options')->where('scope', $scope)->where('is_active', true)->orderBy('sort_order')->get();
    }

    public function validate(Event $event, array $data): void
    {
        $this->ensureSystemFields($event);
        $errors = [];
        $fields = $event->formFields()->with('options')->where('is_active', true)->get();
        $allowed = $fields->groupBy('scope')->map(fn ($items) => $items->pluck('key')->all());
        foreach (array_keys($data['payer_custom'] ?? []) as $key) if (! in_array($key, $allowed['payer'] ?? [], true)) $errors["payer_custom.{$key}"] = 'Nieznane pole formularza.';
        foreach ($data['participants'] ?? [] as $index => $person) {
            foreach (array_keys($person['custom'] ?? []) as $key) if (! in_array($key, $allowed['participant'] ?? [], true)) $errors["participants.{$index}.custom.{$key}"] = 'Nieznane pole formularza.';
            foreach ($person['entry'] ?? [] as $competitionId => $answers) foreach (array_keys($answers ?? []) as $key) if (! in_array($key, $allowed['entry'] ?? [], true)) $errors["participants.{$index}.entry.{$competitionId}.{$key}"] = 'Nieznane pole formularza.';
        }
        foreach ($fields as $field) {
            if ($field->scope === 'payer') {
                $this->check($field, $data['payer_custom'][$field->key] ?? null, "payer_custom.{$field->key}", $errors);
            } elseif ($field->scope === 'participant') {
                foreach ($data['participants'] ?? [] as $index => $person) {
                    $this->check($field, $person['custom'][$field->key] ?? null, "participants.{$index}.custom.{$field->key}", $errors);
                }
            } elseif ($field->scope === 'entry') {
                foreach ($data['participants'] ?? [] as $index => $person) {
                    foreach ($person['competitions'] ?? [] as $competitionId) {
                        $this->check($field, $person['entry'][$competitionId][$field->key] ?? null, "participants.{$index}.entry.{$competitionId}.{$field->key}", $errors);
                    }
                }
            }
        }
        if ($errors) throw ValidationException::withMessages($errors);
    }

    private function check(FormField $field, mixed $value, string $key, array &$errors): void
    {
        $empty = $value === null || $value === '' || $value === [];
        if ($empty && $field->is_required) { $errors[$key] = "Pole „{$field->label}” jest wymagane."; return; }
        if ($empty) return;
        if ($field->type === 'email' && ! filter_var($value, FILTER_VALIDATE_EMAIL)) $errors[$key] = 'Podaj poprawny adres e-mail.';
        if ($field->type === 'number' && ! is_numeric($value)) $errors[$key] = 'Podaj liczbę.';
        if ($field->type === 'date' && ! strtotime((string) $value)) $errors[$key] = 'Podaj poprawną datę.';
        if (in_array($field->type, ['select', 'radio', 'checkbox', 'multiselect'], true)) {
            $values = is_array($value) ? $value : [$value];
            $allowed = $field->options->pluck('value')->all();
            if (array_diff($values, $allowed)) $errors[$key] = 'Wybrano niedozwoloną wartość.';
            if ($field->type === 'checkbox' && ! in_array((string) $value, ['1', 'true', 'on'], true)) $errors[$key] = 'To pole musi być zaznaczone.';
        }
        $rules = $field->validation_rules ?? [];
        if (is_string($value) && isset($rules['min_length']) && mb_strlen($value) < (int) $rules['min_length']) $errors[$key] = 'Wartość jest za krótka.';
        if (is_string($value) && isset($rules['max_length']) && mb_strlen($value) > (int) $rules['max_length']) $errors[$key] = 'Wartość jest za długa.';
        if (is_numeric($value) && isset($rules['min']) && $value < $rules['min']) $errors[$key] = 'Wartość jest zbyt mała.';
        if (is_numeric($value) && isset($rules['max']) && $value > $rules['max']) $errors[$key] = 'Wartość jest zbyt duża.';
    }

    public function storeAnswers(Event $event, array $data, RegistrationOrder $order, Registration $registration, ?CompetitionEntry $entry = null): void
    {
        $sources = ['payer' => $data['payer_custom'] ?? [], 'participant' => $data['participants'][$registration->getAttribute('_input_index')]['custom'] ?? []];
        foreach ($event->formFields()->with('options')->where('is_active', true)->get() as $field) {
            if ($entry && $field->scope !== 'entry') continue;
            if ($field->scope === 'entry' && ! $entry) continue;
            if ($field->scope === 'payer' && $order->answers()->where('form_field_id', $field->id)->exists()) continue;
            $value = $sources[$field->scope][$field->key] ?? null;
            if ($field->scope === 'entry') $value = $data['participants'][$registration->getAttribute('_input_index')]['entry'][$entry->competition_id][$field->key] ?? null;
            if ($value === null || $value === '' || $value === []) continue;
            FormAnswer::create(['event_id' => $event->id, 'form_field_id' => $field->id, 'order_id' => $order->id, 'registration_id' => $field->scope === 'payer' ? null : $registration->id, 'competition_entry_id' => $entry?->id, 'scope' => $field->scope, 'field_key' => $field->key, 'field_label' => $field->label, 'field_type' => $field->type, 'value' => is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : (string) $value]);
        }
    }
}
