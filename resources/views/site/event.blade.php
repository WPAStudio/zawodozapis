@extends('layouts.app')
@section('title', $event->name . ' – Zawodozapis')
@section('content')
<a class="back-link" href="{{ route('home') }}">← Wszystkie wydarzenia</a>
<section class="event-hero"><p class="eyebrow">REJESTRACJA ZAWODNIKÓW</p><h1>{{ $event->name }}</h1><div class="hero-meta"><span>◷ {{ $event->starts_at->format('d.m.Y H:i') }}</span><span>⌖ {{ $event->location_name ?: 'Lokalizacja do ogłoszenia' }}</span></div>
@if($event->description)<p class="description">{{ $event->description }}</p>@endif</section>
<div class="split-layout registration-layout"><div>
    <div class="card"><div class="section-head"><h2>Konkurencje</h2><span class="muted small">Ceny za jednego zawodnika</span></div>
        @forelse($event->competitions as $competition)
            <div class="list-row"><div><strong>{{ $competition->name }}</strong><p class="small muted">{{ $competition->description }}</p><p class="small muted">Zajęte: {{ $competition->occupied() }} / {{ $competition->capacity ?? '∞' }}@if($competition->isFull()) · <strong>brak miejsc</strong>@endif</p></div><strong class="price">{{ number_format($competition->price_minor/100,2,',',' ') }} zł</strong></div>
            @if($competition->waitlist_enabled && $competition->capacity !== null && $event->isOpen() && ($competition->isFull() || $competition->waitlistEntries()->where('status', 'waiting')->exists()))
                @php $waiting = $competition->waitlistEntries()->where('status', 'waiting')->count(); $privacyDoc = $legalDocuments->first(fn ($d) => $d->type === 'privacy' && ! $d->event_id); @endphp
                <details class="competition-details waitlist-box" @if(old('waitlist_competition') == $competition->id) open @endif>
                    <summary><span><strong>Zapisz się na listę rezerwową</strong><small>Czeka: {{ $waiting }} {{ $waiting === 1 ? 'osoba' : 'osób' }}. Gdy zwolni się miejsce, wyślemy e-mail z propozycją.</small></span><span>▾</span></summary>
                    <form method="post" action="{{ route('waitlist.store', [$event->slug, $competition]) }}" class="form-grid detail-body">@csrf
                        <input type="hidden" name="waitlist_competition" value="{{ $competition->id }}">
                        <label>Imię *<input name="first_name" required maxlength="100" value="{{ old('waitlist_competition') == $competition->id ? old('first_name') : '' }}"></label>
                        <label>Nazwisko *<input name="last_name" required maxlength="100" value="{{ old('waitlist_competition') == $competition->id ? old('last_name') : '' }}"></label>
                        <label>E-mail *<input name="email" type="email" required maxlength="255" value="{{ old('waitlist_competition') == $competition->id ? old('email') : '' }}"></label>
                        <label>Telefon<input name="phone" type="tel" maxlength="40" value="{{ old('waitlist_competition') == $competition->id ? old('phone') : '' }}"></label>
                        <label class="full">Klub<input name="club_name" maxlength="255" value="{{ old('waitlist_competition') == $competition->id ? old('club_name') : '' }}"></label>
                        @if($privacyDoc)
                            <label class="checkbox-line terms full"><input type="checkbox" name="accept_privacy" value="1" required><span>Akceptuję <a href="{{ route('legal.show', 'privacy') }}" target="_blank" rel="noopener">{{ $privacyDoc->title }}</a> *</span></label>
                        @endif
                        <button class="btn quiet full" type="submit">Dołącz do listy rezerwowej</button>
                        <p class="fine full">Zapis na listę nie jest rezerwacją. Zaproponowane miejsce czeka na Ciebie {{ config('zawodozapis.waitlist_offer_hours') }} godz.</p>
                    </form>
                </details>
            @endif
        @empty<p class="muted">Brak dostępnych konkurencji.</p>@endforelse
    </div>
    <div class="card note-card"><h3>Jak działają zapisy?</h3><p>W jednym zamówieniu możesz dodać kilku zawodników. @if($onlineProviders)Po zapisaniu zgłoszenia zapłacisz online lub przelewem tradycyjnym.@else Obecnie dostępna jest płatność przelewem tradycyjnym, którą organizator potwierdza ręcznie.@endif</p><p class="muted small">Miejsca są zarezerwowane przez {{ config('zawodozapis.manual_payment_hours') }} godzin od zgłoszenia. Nieopłacone rezerwacje wygasają automatycznie.</p></div>
</div>
<div class="card"><h2>Zapisz zawodników</h2>
@if($event->isOpen() && $event->competitions->isNotEmpty())
    <form id="registration-form" action="{{ route('registrations.store', $event->slug) }}" method="post">@csrf
        <p class="label-title">Osoba zgłaszająca i płatnik</p><div class="stack">
            <label>Imię i nazwisko *<input required name="payer_name" autocomplete="name" maxlength="255" value="{{ old('payer_name') }}"></label>
            <label>Adres e-mail *<input required name="payer_email" type="email" autocomplete="email" maxlength="255" value="{{ old('payer_email') }}"></label>
            <label>Telefon<input name="payer_phone" type="tel" autocomplete="tel" maxlength="40" value="{{ old('payer_phone') }}"></label>
            @foreach($formFields['payer'] as $field)
                <label>{{ $field->label }} @if($field->is_required)*@endif @if($field->help_text)<small>{{ $field->help_text }}</small>@endif
                    @include('site.form-field', ['field' => $field, 'name' => "payer_custom[{$field->key}]", 'value' => old("payer_custom.{$field->key}", $field->default_value)])
                </label>
            @endforeach
        </div>
        <div class="section-head section-spacer"><h3>Zawodnicy</h3><button type="button" class="btn quiet" id="add-person">+ Dodaj zawodnika</button></div>
        <div id="participants">
            @foreach(old('participants', [['first_name' => '', 'last_name' => '', 'club_name' => '', 'competitions' => []]]) as $idx => $person)
                @include('site.participant', ['idx' => $idx, 'person' => $person, 'competitions' => $event->competitions])
            @endforeach
        </div>
        <template id="person-template">@include('site.participant', ['idx' => '__INDEX__', 'person' => [], 'competitions' => $event->competitions])</template>
        <label class="checkbox-line terms"><input required type="checkbox" name="accept_terms" value="1" @checked(old('accept_terms'))>Potwierdzam poprawność podanych danych wszystkich zgłaszanych zawodników i że mam ich zgodę na przekazanie tych danych organizatorowi. *</label>
        @foreach($legalDocuments as $document)
            @php $docUrl = $document->event_id ? route('legal.event', [$event->slug, $document->type]) : route('legal.show', $document->type); @endphp
            <label class="checkbox-line terms"><input type="checkbox" name="consents[{{ $document->id }}]" value="1" @if($document->is_required) required @endif @checked(old("consents.{$document->id}"))>
                <span>{{ $document->is_required ? 'Akceptuję' : 'Wyrażam zgodę:' }} <a href="{{ $docUrl }}" target="_blank" rel="noopener">{{ $document->title }}</a> (wersja {{ $document->version }}){{ $document->is_required ? ' *' : ' (dobrowolnie, możesz ją wycofać w każdej chwili)' }}</span></label>
        @endforeach
        <div class="total"><span>Łączny koszt</span><strong id="total-price">0,00 zł</strong></div>
        <button class="btn primary big full-button" type="submit">Zarezerwuj starty →</button>
        <p class="fine">Informacje o płatności zostaną wyświetlone po zapisaniu zgłoszenia i wysłane e-mailem. Kwotę oblicza system na podstawie cen konkurencji.</p>
    </form>
@else
    <div class="notice">Zapisy na to wydarzenie są obecnie zamknięte.</div>
@endif
</div></div>
@endsection
@push('scripts')
<script>
(() => {
 const form = document.getElementById('registration-form'); if (!form) return;
 const root = document.getElementById('participants');
 const template = document.getElementById('person-template').innerHTML;
 let next = {{ (int) count(old('participants', [0])) }};
 const money = cents => new Intl.NumberFormat('pl-PL', {style:'currency', currency:'PLN'}).format(cents/100);
 const update = () => { let cents = 0; root.querySelectorAll('.competition-check:checked').forEach(x => cents += Number(x.dataset.price)); document.getElementById('total-price').textContent = money(cents); };
 document.getElementById('add-person').addEventListener('click', () => {
   if (root.querySelectorAll('.participant-card').length >= 10) return alert('Maksymalnie 10 zawodników w jednym zamówieniu.');
   root.insertAdjacentHTML('beforeend', template.replaceAll('__INDEX__', String(next++)));
   update();
 });
 root.addEventListener('click', e => { if (!e.target.matches('.remove-person')) return; if(root.querySelectorAll('.participant-card').length === 1) return alert('Wymagany jest co najmniej jeden zawodnik.'); e.target.closest('.participant-card').remove(); update(); });
 root.addEventListener('change', update);
 form.addEventListener('submit', e => {
   for (const p of root.querySelectorAll('.participant-card')) {
     if (!p.querySelector('.competition-check:checked')) { e.preventDefault(); alert('Każdy zawodnik musi mieć wybraną co najmniej jedną konkurencję.'); return; }
   }
 });
 update();
})();
</script>
@endpush
