<!doctype html><html lang="pl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;background:#f1f5f9;font-family:Arial,sans-serif;color:#192a37">
<table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%"><tr><td align="center" style="padding:32px 16px">
<table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="max-width:580px;background:white;border-radius:18px;overflow:hidden">
<tr><td style="background:#112c35;color:white;padding:32px"><strong style="letter-spacing:2px">◎ ZAWODOZAPIS</strong><h1 style="font-size:25px;margin-bottom:0">{{ $kind === 'confirmed' ? 'Twoje starty są potwierdzone!' : 'Zgłoszenie zostało przyjęte' }}</h1></td></tr>
<tr><td style="padding:32px"><p>Dzień dobry, {{ $order->payer_name }}!</p><p>{{ $kind === 'confirmed' ? 'Twoje zgłoszenie zostało potwierdzone (opłacone lub bezpłatne).' : 'Otrzymaliśmy zgłoszenie. Aby potwierdzić starty, opłać zamówienie przelewem tradycyjnym zgodnie z informacjami na stronie zgłoszenia.' }}</p>
<h2 style="font-size:18px">{{ $order->event->name }}</h2>
@foreach($order->registrations as $registration)<p style="padding:12px 0;border-bottom:1px solid #e5e7eb"><strong>{{ $registration->first_name }} {{ $registration->last_name }}</strong><br><span style="color:#667887;font-size:14px">{{ $registration->entries->pluck('competition.name')->join(', ') }}</span></p>@endforeach
<p><strong>Kwota: {{ number_format($order->total_minor / 100, 2, ',', ' ') }} zł</strong></p>
<p><a href="{{ $link }}" style="display:inline-block;background:#0f806b;color:white;text-decoration:none;padding:14px 24px;border-radius:8px;font-weight:bold">Zobacz zgłoszenie</a></p>
<p style="color:#667887;font-size:12px">Nie udostępniaj tego linku osobom postronnym.</p></td></tr></table></td></tr></table>
</body></html>
