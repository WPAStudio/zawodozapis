<!doctype html><html lang="pl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;background:#f1f5f9;font-family:Arial,sans-serif;color:#192a37">
<table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%"><tr><td align="center" style="padding:32px 16px">
<table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="max-width:580px;background:white;border-radius:18px;overflow:hidden">
<tr><td style="background:#112c35;color:white;padding:32px"><strong style="letter-spacing:2px">◎ ZAWODOZAPIS</strong><h1 style="font-size:25px;margin-bottom:0">
@if($kind === 'offered') Zwolniło się miejsce! @elseif($kind === 'expired') Oferta miejsca wygasła @else Jesteś na liście rezerwowej @endif</h1></td></tr>
<tr><td style="padding:32px"><p>Dzień dobry, {{ $entry->first_name }}!</p>
<p><strong>{{ $entry->event->name }}</strong> · {{ $entry->competition->name }}<br><span style="color:#667887;font-size:14px">{{ $entry->event->starts_at->format('d.m.Y H:i') }}</span></p>
@if($kind === 'offered')
<p>W konkurencji zwolniło się miejsce i rezerwujemy je dla Ciebie do <strong>{{ $entry->offer_expires_at->format('d.m.Y H:i') }}</strong>. Aby je przyjąć, otwórz link i wypełnij zgłoszenie. Po tym terminie miejsce otrzyma kolejna osoba.</p>
<p><a href="{{ $link }}" style="display:inline-block;background:#0f806b;color:white;text-decoration:none;padding:14px 24px;border-radius:8px;font-weight:bold">Przyjmij miejsce</a></p>
@elseif($kind === 'expired')
<p>Nie potwierdziłeś zaproponowanego miejsca w wyznaczonym terminie, więc przekazaliśmy je kolejnej osobie. Jeżeli nadal chcesz wystartować, możesz ponownie zapisać się na listę rezerwową na stronie zawodów.</p>
@else
<p>Zapisaliśmy Cię na listę rezerwową. To jeszcze nie jest rezerwacja miejsca. Gdy miejsce się zwolni, wyślemy wiadomość z linkiem — będziesz mieć {{ config('zawodozapis.waitlist_offer_hours') }} godz. na potwierdzenie.</p>
<p><a href="{{ $link }}" style="color:#0f806b;font-weight:bold">Sprawdź swoją pozycję lub zrezygnuj</a></p>
@endif
<p style="color:#667887;font-size:12px">Nie udostępniaj tego linku osobom postronnym.</p></td></tr></table></td></tr></table>
</body></html>
