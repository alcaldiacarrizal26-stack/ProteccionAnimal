<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? config('app.name', 'Protección Animal Carrizal') }}</title>
</head>
<body style="margin:0;padding:0;background:#f1f7f2;font-family:Arial,Helvetica,sans-serif;color:#24352a;">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f1f7f2;padding:28px 12px;">
<tr><td align="center">
<table role="presentation" width="600" cellspacing="0" cellpadding="0" style="width:100%;max-width:600px;background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #dce9df;">
<tr><td style="background:#176b43;padding:22px 28px;text-align:center;">
<table role="presentation" cellspacing="0" cellpadding="0" align="center"><tr>
<td style="padding:0 12px;vertical-align:middle;"><img src="{{ asset('images/p_animal.png') }}" alt="Dirección de Protección Animal" style="display:block;max-width:82px;max-height:74px;width:auto;height:auto;background:#ffffff;border-radius:8px;padding:5px;"></td>
<td style="padding:0 12px;vertical-align:middle;"><img src="{{ asset('images/carrizal.png') }}" alt="Alcaldía de Carrizal" style="display:block;max-width:82px;max-height:74px;width:auto;height:auto;background:#ffffff;border-radius:8px;padding:5px;"></td>
</tr></table>
<p style="margin:14px 0 0;color:#ffffff;font-size:13px;letter-spacing:.4px;">ALCALDÍA DEL MUNICIPIO CARRIZAL</p>
<p style="margin:4px 0 0;color:#e3f5e9;font-size:12px;">Dirección de Protección Animal</p>
</td></tr>
<tr><td style="padding:30px 32px 26px;">
<h1 style="margin:0 0 18px;font-size:23px;line-height:1.3;color:#176b43;">{{ $title }}</h1>
<p style="margin:0 0 16px;font-size:15px;line-height:1.7;">{{ $greeting }}</p>
@foreach(($paragraphs ?? []) as $paragraph)
<p style="margin:0 0 15px;font-size:15px;line-height:1.7;color:#34483a;">{{ $paragraph }}</p>
@endforeach
@if(!empty($details))
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:18px 0;background:#f2f8f3;border:1px solid #d8e9dc;border-radius:8px;">
@foreach($details as $label => $value)
<tr><td style="padding:12px 14px;font-size:13px;color:#42604b;font-weight:bold;width:38%;vertical-align:top;">{{ $label }}</td><td style="padding:12px 14px;font-size:14px;line-height:1.6;color:#203b2a;">{{ $value }}</td></tr>
@endforeach
</table>
@endif
@if(!empty($actionText) && !empty($actionUrl))
<p style="margin:24px 0;text-align:center;"><a href="{{ $actionUrl }}" style="display:inline-block;padding:13px 22px;background:#218653;color:#ffffff;text-decoration:none;font-size:14px;font-weight:bold;border-radius:7px;">{{ $actionText }}</a></p>
<p style="font-size:12px;line-height:1.6;color:#6a7c70;">Si el botón no funciona, copia este enlace en tu navegador:<br><a href="{{ $actionUrl }}" style="color:#176b43;word-break:break-all;">{{ $actionUrl }}</a></p>
@endif
<p style="margin:24px 0 0;border-top:1px solid #e4ece6;padding-top:18px;font-size:13px;line-height:1.7;color:#617267;">Atentamente,<br><strong style="color:#176b43;">Dirección de Protección Animal</strong><br>Alcaldía del Municipio Carrizal</p>
</td></tr>
<tr><td style="background:#e8f2ea;padding:14px 24px;text-align:center;font-size:11px;line-height:1.5;color:#5b7161;">Mensaje automático de la plataforma de Protección Animal Carrizal. Por favor, no respondas directamente a este correo.</td></tr>
</table>
</td></tr></table>
</body>
</html>
