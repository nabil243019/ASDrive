<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ $judul }}</title></head>
<body style="margin:0;background:#f3f4f6;font-family:Arial,Helvetica,sans-serif;color:#111827;">
<table width="100%" cellpadding="0" cellspacing="0" style="padding:24px 0;"><tr><td align="center">
  <table width="560" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:8px;overflow:hidden;">
    <tr><td style="background:#ffffff;color:#333;padding:16px 24px;font-size:18px;font-weight:bold;border-bottom:4px solid #fcc800;"><img src="{{ $message->embed(public_path('img/logo-horizontal.png')) }}" height="34" alt="ASNET" style="vertical-align:middle;margin-right:12px;border:0;height:34px;">ASDrive</td></tr>
    <tr><td style="padding:24px;">
      @if($namaPenerima)<p style="margin:0 0 12px;">Halo {{ $namaPenerima }},</p>@endif
      <h2 style="margin:0 0 12px;font-size:18px;">{{ $judul }}</h2>
      <p style="margin:0 0 16px;line-height:1.5;white-space:pre-line;">{{ $isi }}</p>
      <p style="margin:24px 0 0;font-size:12px;color:#6b7280;">Email otomatis dari sistem ASDrive PT Usaha Adi Sanggoro. Jangan membalas email ini.
      Anda dapat mematikan notifikasi email melalui menu Profil di aplikasi.</p>
    </td></tr>
  </table>
</td></tr></table>
</body>
</html>
