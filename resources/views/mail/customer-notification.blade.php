<!doctype html>
<html lang="{{ $locale }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ $title }}</title></head>
<body style="margin:0;padding:0;background:#06111e;color:#f8fafc;font-family:Inter,Arial,sans-serif;">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#06111e;padding:24px 10px;"><tr><td align="center">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:640px;background:#0a1b2c;border:1px solid #19334c;border-radius:24px;overflow:hidden;box-shadow:0 22px 70px rgba(0,0,0,.38);">
<tr><td background="{{ $headerImage }}" style="background:#0b2135 url('{{ $headerImage }}') center/cover no-repeat;padding:34px 38px 86px;">
<table role="presentation" cellspacing="0" cellpadding="0"><tr><td style="width:48px;height:48px;background:#c8ff00;border-radius:14px;text-align:center;color:#06111e;font-size:26px;font-weight:900;">B</td><td style="padding-left:14px;color:#fff;font-size:25px;font-weight:800;letter-spacing:-.4px;">BiKuBe</td></tr></table>
<div style="margin-top:54px;color:#c8ff00;font-size:12px;font-weight:800;letter-spacing:1.8px;text-transform:uppercase;">{{ $eyebrow }}</div>
<h1 style="margin:10px 0 0;color:#fff;font-size:32px;line-height:1.16;letter-spacing:-.7px;">{{ $title }}</h1>
</td></tr>
<tr><td style="padding:38px 38px 24px;">
<p style="margin:0 0 18px;color:#fff;font-size:20px;font-weight:700;">{{ $greeting }}</p>
<p style="margin:0;color:#c8d5e3;font-size:17px;line-height:1.65;">{{ $body }}</p>
@if($url)<table role="presentation" cellspacing="0" cellpadding="0" style="margin:30px 0;"><tr><td bgcolor="#c8ff00" style="border:2px solid #c8ff00;border-radius:12px;"><a href="{{ $url }}" style="display:inline-block;padding:15px 25px;color:#06111e;text-decoration:none;font-size:16px;font-weight:850;">{{ $actionLabel }} →</a></td></tr></table>@endif
<div style="margin-top:28px;padding:17px 18px;border-left:3px solid #c8ff00;background:#0d2439;border-radius:0 12px 12px 0;color:#aebfd0;font-size:14px;line-height:1.55;">{{ $footer }}</div>
@if($url)<p style="margin:27px 0 0;color:#8297aa;font-size:12px;line-height:1.55;">{{ $fallback }}<br><a href="{{ $url }}" style="color:#bfe8ff;word-break:break-all;">{{ $url }}</a></p>@endif
</td></tr>
<tr><td style="padding:22px 38px 30px;border-top:1px solid #19334c;color:#71869a;font-size:12px;line-height:1.6;"><strong style="color:#a9bbca;">BiKuBe</strong> · Lokale tjenester, trygt organisert.<br>© {{ date('Y') }} BiKuBe</td></tr>
</table></td></tr></table></body></html>
