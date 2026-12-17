{{-- Общий макет писем. --}}
<!DOCTYPE html>
<html lang="ru">
<head><meta charset="utf-8"><title>EcoCity</title></head>
<body style="margin:0;padding:24px;background:#eaf6ec;font-family:Arial,sans-serif;color:#1b2a21;">
<table role="presentation" width="100%" style="max-width:600px;margin:0 auto;background:#ffffff;border-radius:12px;">
    <tr><td style="padding:24px 28px;background:#16452c;color:#ffffff;border-radius:12px 12px 0 0;font-size:22px;font-weight:bold;">EcoCity</td></tr>
    <tr><td style="padding:24px 28px;font-size:16px;line-height:1.6;">@yield('body')</td></tr>
    <tr><td style="padding:16px 28px;font-size:13px;color:#4f6357;">Чистый город начинается с тебя. © {{ now()->year }} EcoCity</td></tr>
</table>
</body>
</html>
