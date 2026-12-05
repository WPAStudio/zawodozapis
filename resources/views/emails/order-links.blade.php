<!doctype html><html lang="pl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;background:#f1f5f9;font-family:Arial,sans-serif;color:#192a37">
<table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%"><tr><td align="center" style="padding:32px 16px">
<table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="max-width:580px;background:white;border-radius:18px;overflow:hidden">
<tr><td style="background:#112c35;color:white;padding:32px"><strong style="letter-spacing:2px">◎ ZAWODOZAPIS</strong><h1 style="font-size:25px;margin-bottom:0">Twoje zgłoszenia</h1></td></tr>
<tr><td style="padding:32px"><p>Dzień dobry!</p><p>Na prośbę złożoną na stronie przesyłamy linki do zgłoszeń powiązanych z tym adresem e-mail.</p>
@foreach($orders as $row)
<p style="padding:12px 0;border-bottom:1px solid #e5e7eb"><strong>{{ $row['order']->event->name }}</strong><br><span style="color:#667887;font-size:14px">{{ $row['order']->created_at->format('d.m.Y') }} · {{ $row['order']->statusLabel() }} · {{ number_format($row['order']->total_minor / 100, 2, ',', ' ') }} zł</span><br><a href="{{ $row['link'] }}" style="color:#0f806b;font-weight:bold">Zobacz zgłoszenie</a></p>
@endforeach
<p style="color:#667887;font-size:12px">Jeżeli to nie Ty prosiłeś o linki, zignoruj tę wiadomość. Nie udostępniaj linków osobom postronnym.</p></td></tr></table></td></tr></table>
</body></html>
