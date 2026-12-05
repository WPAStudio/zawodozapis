<fieldset class="participant-card">
    <div class="participant-title"><legend><strong>Zawodnik</strong></legend><button type="button" class="remove-person link-button">Usuń</button></div>
    <div class="form-grid">
        <label>Imię *<input name="participants[{{ $idx }}][first_name]" required maxlength="100" value="{{ $person['first_name'] ?? '' }}"></label>
        <label>Nazwisko *<input name="participants[{{ $idx }}][last_name]" required maxlength="100" value="{{ $person['last_name'] ?? '' }}"></label>
        <label class="full">Klub<input name="participants[{{ $idx }}][club_name]" maxlength="255" value="{{ $person['club_name'] ?? '' }}"></label>
        @foreach(($formFields['participant'] ?? []) as $field)
            <label class="full">{{ $field->label }} @if($field->is_required)*@endif @if($field->help_text)<small>{{ $field->help_text }}</small>@endif
                @include('site.form-field', ['field' => $field, 'name' => "participants[{$idx}][custom][{$field->key}]", 'value' => $person['custom'][$field->key] ?? $field->default_value])
            </label>
        @endforeach
    </div>
    <p class="label-title">Wybierz konkurencje *</p>
    <div class="competition-choices">
        @foreach($competitions as $competition)
        @php $full = $competition->isFull(); @endphp
        <label class="choice @if($full) is-full @endif"><input type="checkbox" class="competition-check" name="participants[{{ $idx }}][competitions][]" value="{{ $competition->id }}" data-price="{{ $competition->price_minor }}" @checked(! $full && in_array($competition->id, array_map('intval', $person['competitions'] ?? []))) @disabled($full)>
            <span><strong>{{ $competition->name }}</strong><small>{{ number_format($competition->price_minor/100, 2, ',', ' ') }} zł · {{ $competition->capacity === null ? 'bez limitu' : 'limit '.$competition->capacity.' osób' }}@if($full) · brak miejsc{{ $competition->waitlist_enabled ? ' – zapisz się na listę rezerwową powyżej' : '' }}@endif</small></span>
        </label>
        @if($competition->slots->isNotEmpty())
        <label class="slot-choice">{{ $competition->start_time_required ? 'Godzina startu *' : 'Godzina startu (opcjonalnie)' }}
            <select name="participants[{{ $idx }}][slots][{{ $competition->id }}]">
                <option value="">Wybierz slot</option>
                @foreach($competition->slots as $slot)
                    @if($slot->occupied() < $slot->capacity)
                    <option value="{{ $slot->id }}" @selected(($person['slots'][$competition->id] ?? null) == $slot->id)>{{ $slot->starts_at->format('d.m.Y H:i') }}–{{ $slot->ends_at->format('H:i') }} (wolne: {{ $slot->capacity - $slot->occupied() }})</option>
                    @endif
                @endforeach
            </select>
        </label>
        @endif
        @foreach(($formFields['entry'] ?? []) as $field)
            <label class="slot-choice">{{ $field->label }} @if($field->is_required)*@endif
                @include('site.form-field', ['field' => $field, 'name' => "participants[{$idx}][entry][{$competition->id}][{$field->key}]", 'value' => $person['entry'][$competition->id][$field->key] ?? $field->default_value])
            </label>
        @endforeach
        @endforeach
    </div>
</fieldset>
