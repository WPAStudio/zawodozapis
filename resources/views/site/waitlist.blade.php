@extends('layouts.app')
@section('title', 'Lista rezerwowa – Zawodozapis')
@section('content')
<div class="order-wrap">
    <p class="eyebrow">LISTA REZERWOWA</p>
    <h1>{{ $entry->first_name }} {{ $entry->last_name }}</h1>
    <div class="card">
        <h2>{{ $entry->event->name }}</h2>
        <p class="muted">{{ $entry->competition->name }} · {{ $entry->event->starts_at->format('d.m.Y H:i') }} · {{ $entry->event->location_name }}</p>
        @switch($entry->status)
            @case('waiting')
                <div class="notice"><strong>Jesteś {{ $position }}. w kolejce.</strong> Gdy zwolni się miejsce, wyślemy e-mail na {{ $entry->email }}. Na potwierdzenie będziesz mieć {{ config('zawodozapis.waitlist_offer_hours') }} godz.</div>
                @break
            @case('offered')
                @if($entry->isActiveOffer())
                    <div class="notice success"><strong>Zwolniło się miejsce!</strong> Rezerwujemy je dla Ciebie do {{ $entry->offer_expires_at->format('d.m.Y H:i') }}. Wypełnij zgłoszenie poniżej.</div>
                @else
                    <div class="notice error">Termin oferty minął {{ $entry->offer_expires_at->format('d.m.Y H:i') }}.</div>
                @endif
                @break
            @case('accepted')
                <div class="notice success">Przyjęto miejsce — zgłoszenie zostało utworzone. Szczegóły i dane do płatności otrzymałeś e-mailem.</div>
                @break
            @default
                <div class="notice error">Status: {{ $entry->statusLabel() }}.</div>
        @endswitch
    </div>

    @if($entry->isActiveOffer())
        @php $competition = $entry->competition; $money = number_format($competition->price_minor / 100, 2, ',', ' ').' zł'; @endphp
        <div class="card"><h2>Potwierdź zgłoszenie</h2>
            <form method="post" action="{{ $entry->signedUrl('waitlist.accept') }}" class="stack">@csrf
                <p class="label-title">Osoba zgłaszająca i płatnik</p>
                <label>Imię i nazwisko *<input name="payer_name" required maxlength="255" value="{{ old('payer_name', $entry->first_name.' '.$entry->last_name) }}"></label>
                <label>E-mail<input value="{{ $entry->email }}" disabled></label>
                <label>Telefon<input name="payer_phone" type="tel" maxlength="40" value="{{ old('payer_phone', $entry->phone) }}"></label>
                @foreach($formFields['payer'] as $field)
                    <label>{{ $field->label }} @if($field->is_required)*@endif @if($field->help_text)<small>{{ $field->help_text }}</small>@endif
                        @include('site.form-field', ['field' => $field, 'name' => "payer_custom[{$field->key}]", 'value' => old("payer_custom.{$field->key}", $field->default_value)])</label>
                @endforeach
                <p class="label-title">Zawodnik: {{ $entry->first_name }} {{ $entry->last_name }}</p>
                <label>Klub<input name="club_name" maxlength="255" value="{{ old('club_name', $entry->club_name) }}"></label>
                @foreach($formFields['participant'] as $field)
                    <label>{{ $field->label }} @if($field->is_required)*@endif @if($field->help_text)<small>{{ $field->help_text }}</small>@endif
                        @include('site.form-field', ['field' => $field, 'name' => "custom[{$field->key}]", 'value' => old("custom.{$field->key}", $field->default_value)])</label>
                @endforeach
                <div class="list-row"><div><strong>{{ $competition->name }}</strong><p class="muted small">Miejsce zarezerwowane dla Ciebie</p></div><strong class="price">{{ $money }}</strong></div>
                @if($competition->slots->isNotEmpty())
                    <label>{{ $competition->start_time_required ? 'Godzina startu *' : 'Godzina startu (opcjonalnie)' }}
                        <select name="slot" @required($competition->start_time_required)><option value="">Wybierz</option>
                            @foreach($competition->slots as $slot)@if($slot->occupied() < $slot->capacity)<option value="{{ $slot->id }}" @selected(old('slot') == $slot->id)>{{ $slot->starts_at->format('d.m.Y H:i') }}–{{ $slot->ends_at->format('H:i') }} (wolne: {{ $slot->capacity - $slot->occupied() }})</option>@endif @endforeach
                        </select></label>
                @endif
                @foreach($formFields['entry'] as $field)
                    <label>{{ $field->label }} @if($field->is_required)*@endif
                        @include('site.form-field', ['field' => $field, 'name' => "entry[{$competition->id}][{$field->key}]", 'value' => old("entry.{$competition->id}.{$field->key}", $field->default_value)])</label>
                @endforeach
                <label class="checkbox-line terms"><input required type="checkbox" name="accept_terms" value="1">Potwierdzam poprawność podanych danych. *</label>
                @foreach($legalDocuments as $document)
                    @php $docUrl = $document->event_id ? route('legal.event', [$entry->event->slug, $document->type]) : route('legal.show', $document->type); @endphp
                    <label class="checkbox-line terms"><input type="checkbox" name="consents[{{ $document->id }}]" value="1" @if($document->is_required) required @endif @checked(old("consents.{$document->id}"))>
                        <span>{{ $document->is_required ? 'Akceptuję' : 'Wyrażam zgodę:' }} <a href="{{ $docUrl }}" target="_blank" rel="noopener">{{ $document->title }}</a> (wersja {{ $document->version }}){{ $document->is_required ? ' *' : ' (dobrowolnie)' }}</span></label>
                @endforeach
                <div class="total"><span>Do zapłaty</span><strong>{{ $money }}</strong></div>
                <button class="btn primary big full-button" type="submit">Przyjmuję miejsce →</button>
            </form>
        </div>
    @endif

    @if(in_array($entry->status, ['waiting', 'offered'], true))
        <form method="post" action="{{ $entry->signedUrl('waitlist.withdraw') }}" onsubmit="return confirm('Zrezygnować z listy rezerwowej? {{ $entry->status === 'offered' ? 'Miejsce zostanie zaproponowane kolejnej osobie.' : '' }}')">@csrf
            <button class="btn danger" type="submit">{{ $entry->status === 'offered' ? 'Rezygnuję z miejsca' : 'Rezygnuję z listy rezerwowej' }}</button>
        </form>
    @endif
    <p class="muted small">Ten link jest prywatny. Nie udostępniaj go innym osobom.</p>
</div>
@endsection
