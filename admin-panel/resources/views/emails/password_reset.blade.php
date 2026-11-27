<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><title>Atur ulang kata sandi</title></head>
<body style="margin:0;background:#f3f4f6;font-family:Arial,Helvetica,sans-serif;color:#111827;">
<table width="100%" cellpadding="0" cellspacing="0" style="padding:24px 0;"><tr><td align="center">
<table width="560" cellpadding="0" cellspacing="0" style="max-width:560px;background:#fff;border-radius:8px;overflow:hidden;">
<tr><td style="background:#ffffff;color:#333;padding:16px 24px;font-size:18px;font-weight:bold;border-bottom:4px solid #fcc800;"><img src="{{ $message->embed(public_path('img/logo-horizontal.png')) }}" height="34" alt="ASNET" style="vertical-align:middle;margin-right:12px;border:0;height:34px;">ASDrive</td></tr>
<tr><td style="padding:24px;line-height:1.5;">
<p>Halo {{ $nama }},</p>
<p>Kami menerima permintaan untuk mengatur ulang kata sandi akun ASDrive Anda. Klik tombol berikut untuk membuat kata sandi baru:</p>
<p style="margin:24px 0;"><a href="{{ $tautan }}" style="background:#fc5f00;color:#fff;padding:12px 22px;font-weight:bold;border-radius:6px;text-decoration:none;display:inline-block;">Atur Ulang Kata Sandi</a></p>
<p>Tautan ini berlaku {{ $menit }} menit dan hanya dapat dipakai sekali. Jika tombol tidak berfungsi, salin alamat berikut ke peramban:<br><span style="word-break:break-all;font-size:12px;">{{ $tautan }}</span></p>
<p style="color:#6b7280;font-size:12px;">Jika Anda tidak meminta ini, abaikan email ini; kata sandi Anda tidak berubah.</p>
</td></tr></table></td></tr></table></body></html>
