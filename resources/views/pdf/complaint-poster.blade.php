@php
    // Disisipkan langsung karena Dompdf hanya boleh membaca folder font.
    $logo = 'data:image/svg+xml;base64,'.base64_encode(file_get_contents(public_path('images/logo-white.svg')));
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Report a problem</title>
    <style>
        @page { margin: 0; }
        body { margin: 0; font-family: '{{ $font }}', sans-serif; line-height: 1.4; color: #17302d; text-align: center; }
        .band { padding: 20mm 20mm 17mm; background: #0f4f49; color: #ffffff; }
        .logo { height: 11mm; }
        h1 { margin: 9mm 0 0; font-size: 40pt; line-height: 1.1; }
        .qr { width: 112mm; height: 112mm; margin-top: 11mm; }
        .step { margin: 5mm 20mm 0; font-size: 19pt; font-weight: bold; }
        .note { margin: 3mm 30mm 0; font-size: 13pt; }
        .url { margin-top: 7mm; font-size: 11pt; color: #55706c; }
    </style>
</head>
<body>
    <div class="band">
        <img class="logo" src="{{ $logo }}" alt="">
        <h1>Something broken?</h1>
    </div>
    <img class="qr" src="{{ $qrCode }}" alt="">
    <p class="step">Scan to report it</p>
    <p class="note">Enter your room number and phone number, then describe the problem. No account needed.</p>
    <p class="url">{{ $url }}</p>
</body>
</html>
