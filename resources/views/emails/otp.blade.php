@php
  $appUrl = (string) config('app.url', '');
  $isPublicHttps = str_starts_with($appUrl, 'https://')
      && ! str_contains($appUrl, 'localhost')
      && ! str_contains($appUrl, '127.0.0.1');
  $isReset = ($purpose ?? 'login') === 'reset_password';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{ $isReset ? 'Kode Reset Password FoodieCampus' : 'Kode OTP FoodieCampus' }}</title>
</head>
<body style="margin:0;padding:0;background-color:#FFFFFF;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#0F172A;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#FFFFFF;padding:32px 16px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:460px;margin:0 auto;">
          {{-- Header Brand --}}
          <tr>
            <td align="center" style="padding-bottom:20px;">
              <div style="font-size:20px;font-weight:800;letter-spacing:-0.02em;color:#0F172A;">
                Foodie<span style="color:#F97316;">Campus</span>
              </div>
              <div style="font-size:13px;color:#64748B;margin-top:4px;">
                Halo {{ $userName }}, {{ $isReset ? 'gunakan kode OTP berikut untuk mengatur ulang kata sandi akunmu.' : 'gunakan kode berikut untuk verifikasi akunmu.' }}
              </div>
            </td>
          </tr>

          {{-- Kartu OTP Utama (string 6 digit utuh tanpa spasi literal, jarak hanya via CSS letter-spacing) --}}
          <tr>
            <td style="background-color:#F1F5F9;border-radius:16px;padding:24px;text-align:center;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                <tr>
                  <td align="center" style="color:#334155;font-size:14px;font-weight:700;padding-bottom:14px;">
                    {{ $isReset ? 'Kode OTP Reset Password' : 'Kode Verifikasi OTP' }}
                  </td>
                </tr>

                <tr>
                  <td align="center" style="padding-bottom:18px;">
                    <div style="display:inline-block;background-color:#FFFFFF;border:1.5px solid #FED7AA;border-radius:14px;padding:14px 22px 14px 30px;font-family:'Courier New',Courier,monospace;font-size:30px;font-weight:800;color:#0F172A;letter-spacing:8px;user-select:all;-webkit-user-select:all;">{{ $otpCode }}</div>
                  </td>
                </tr>

                <tr>
                  <td align="center">
                    @if ($isPublicHttps && ! $isReset)
                      <a href="{{ url('/verify-otp?email=' . urlencode($userEmail) . '&code=' . $otpCode) }}"
                         style="display:inline-block;border-radius:9999px;background-color:#F97316;color:#FFFFFF;font-size:14px;font-weight:700;padding:12px 28px;text-decoration:none;">
                        Verifikasi otomatis
                      </a>
                    @else
                      <div style="font-size:13px;line-height:1.5;color:#334155;font-weight:600;">
                        Salin 6 digit kode di atas, lalu tekan <b>Ctrl + V</b> di kotak OTP pertama pada FoodieCampus.
                      </div>
                    @endif
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          {{-- Catatan Masa Berlaku --}}
          <tr>
            <td align="center" style="padding-top:18px;font-size:12px;line-height:1.6;color:#64748B;">
              Kode OTP ini hanya berlaku selama <strong>5 menit</strong>. Demi keamanan akun, jangan bagikan kode ini kepada siapa pun.
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
