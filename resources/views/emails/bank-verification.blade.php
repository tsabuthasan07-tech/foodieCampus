<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>{{ $mailSubject }}</title>
</head>
<body style="font-family:'Plus Jakarta Sans',Arial,sans-serif;background:#F8FAFC;margin:0;padding:24px;color:#0F172A">
  <div style="max-width:520px;margin:0 auto;background:#FFFFFF;border:1px solid #E2E8F0;border-radius:16px;padding:24px">
    <div style="font-size:13px;font-weight:800;color:#F97316;letter-spacing:.04em;text-transform:uppercase">FoodieCampus</div>
    <h2 style="margin:8px 0 12px;font-size:20px;color:#0F172A">{{ $heading }}</h2>
    <p style="margin:0 0 14px;font-size:14px;line-height:1.6;color:#334155">{{ $messageBody }}</p>
    @if (! empty($reason))
      <div style="background:#FEF2F2;border:1px solid #FECACA;border-radius:12px;padding:12px 14px;margin:0 0 16px;font-size:13.5px;color:#B91C1C">
        <strong>Alasan penolakan:</strong><br>{{ $reason }}
      </div>
    @endif
    @if (! empty($ctaLabel) && ! empty($ctaUrl))
      <a href="{{ $ctaUrl }}" style="display:inline-block;background:#F97316;color:#FFFFFF;text-decoration:none;font-weight:700;font-size:14px;padding:10px 20px;border-radius:9999px">{{ $ctaLabel }}</a>
    @endif
    <hr style="border:none;border-top:1px solid #E2E8F0;margin:20px 0 12px">
    <p style="margin:0;font-size:12px;color:#94A3B8">Email ini dikirim otomatis oleh sistem FoodieCampus.</p>
  </div>
</body>
</html>
