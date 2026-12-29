@php
    use App\Models\Payslip;
    $certDate = $intern->certificate_date ?? now(App\Models\Intern::TIMEZONE);
    $len = mb_strlen($intern->name);
    $nameSize = $len > 42 ? '21pt' : ($len > 30 ? '27pt' : '34pt');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sertifikat PKL {{ $intern->name }}</title>
    <link rel="shortcut icon" href="{{ asset('mysifa-ecommerce-site/assets/mysifa-logo.jpg') }}">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <style>
        :root { --navy: #0b2a4a; --blue: #0c86d6; --sky: #38b6f1; --ink: #24364a; --mute: #5d6f82; }
        * { box-sizing: border-box; margin: 0; }
        body { font-family: 'Inter', Arial, sans-serif; background: #e9eef3; color: var(--ink); }

        .bar { max-width: 297mm; margin: 20px auto 0; padding: 12px 16px; background: #fff; border: 1px solid #d8e0e8; border-radius: 10px;
               display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: space-between; font-size: 14px; }
        .bar .actions { display: flex; flex-wrap: wrap; gap: 8px; }
        .bar a, .bar button { font: 600 14px 'Inter', Arial, sans-serif; padding: 9px 14px; border-radius: 8px; border: 1px solid #cbd6e0;
               background: #fff; color: var(--ink); text-decoration: none; cursor: pointer; }
        .bar .primary { background: var(--blue); border-color: var(--blue); color: #fff; }
        .bar .publish { background: #0a7f55; border-color: #0a7f55; color: #fff; }
        .flash { max-width: 297mm; margin: 12px auto 0; padding: 11px 16px; border-radius: 10px; font-size: 14px; }
        .flash.ok { background: #e3f6ec; color: #075d3e; } .flash.err { background: #fdeaea; color: #92201f; }
        .stage { overflow-x: auto; padding: 20px; }

        .sheet { position: relative; width: 297mm; height: 210mm; margin: 0 auto; background: #fff; overflow: hidden; box-shadow: 0 10px 34px rgba(11, 42, 74, .16); }
        .sheet > svg { position: absolute; inset: 0; width: 100%; height: 100%; }
        .content { position: absolute; inset: 14mm 24mm 13mm; display: flex; flex-direction: column; align-items: center; text-align: center; }
        .logo { height: 29mm; width: auto; }
        .company { margin-top: 2mm; font-size: 10.5pt; font-weight: 700; letter-spacing: .08em; color: var(--navy); }
        h1 { margin-top: 4.5mm; font: 700 35pt/1 'Playfair Display', Georgia, serif; letter-spacing: .1em; text-indent: .1em; color: var(--navy); }
        .sub { margin-top: 2.5mm; font-size: 12pt; font-weight: 600; color: var(--blue); }
        .no { margin-top: 1.5mm; font-size: 9.5pt; color: var(--mute); }
        .given { margin-top: 5.5mm; font-size: 10.5pt; color: var(--mute); }
        .name { margin-top: 2mm; font-family: 'Playfair Display', Georgia, serif; font-weight: 700; line-height: 1.15; color: var(--navy); }
        .origin { margin-top: 2mm; font-size: 11pt; line-height: 1.45; }
        .body { margin-top: 4mm; max-width: 215mm; font-size: 11.5pt; line-height: 1.6; text-wrap: balance; }
        .body b { color: var(--navy); }
        .foot { margin-top: auto; width: 100%; display: grid; grid-template-columns: 1fr 34mm 1fr; align-items: end; gap: 8mm; font-size: 10pt; }
        .sign .space { height: 19mm; }
        .sign .who { display: inline-block; min-width: 62mm; padding-bottom: 1mm; border-bottom: 1px solid var(--navy); font-weight: 700; color: var(--navy); }
        .sign .role { margin-top: 1mm; color: var(--mute); }
        .qr { font-size: 7pt; line-height: 1.35; color: var(--mute); }
        .qr #cert-qr { display: inline-block; margin-bottom: 1mm; }
        .qr #cert-qr img, .qr #cert-qr canvas { width: 20mm; height: 20mm; }
        .draft { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; font: 800 120pt 'Inter', Arial, sans-serif;
                 color: rgba(200, 60, 40, .13); transform: rotate(-24deg); pointer-events: none; }

        @media print {
            @page { size: A4 landscape; margin: 0; }
            html, body { background: #fff; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .no-print { display: none !important; }
            .stage { padding: 0; overflow: visible; }
            .sheet { box-shadow: none; height: 209.5mm; }
        }
    </style>
</head>
<body>
    <div class="bar no-print">
        <span>{{ $intern->isPublished() ? 'Sertifikat resmi, terbit '.$intern->published_at->timezone(App\Models\Intern::TIMEZONE)->format('d/m/Y H:i') : 'Draf. Periksa isinya, lalu klik Terbitkan untuk mendapat nomor dan QR.' }}</span>
        <div class="actions">
            <a href="{{ route('admin.interns.index') }}">Kembali</a>
            @unless ($intern->isPublished())
                <a href="{{ route('admin.interns.edit', $intern) }}">Edit</a>
            @endunless
            <form method="POST" action="{{ route('admin.interns.publish', $intern) }}" @if ($intern->isPublished()) onsubmit="return confirm('Batalkan terbit? QR pada sertifikat yang sudah dicetak tidak akan berlaku.');" @endif>
                @csrf
                <button class="{{ $intern->isPublished() ? '' : 'publish' }}">{{ $intern->isPublished() ? 'Batalkan Terbit' : 'Terbitkan' }}</button>
            </form>
            <button type="button" class="{{ $intern->isPublished() ? 'primary' : '' }}" onclick="window.print()">Cetak / Simpan PDF</button>
        </div>
    </div>
    @if (session('success')) <div class="flash ok no-print">{{ session('success') }}</div> @endif
    @if (session('error')) <div class="flash err no-print">{{ session('error') }}</div> @endif

    <div class="stage">
        <main class="sheet">
            {{-- Bingkai: garis tipis dengan sudut biru --}}
            <svg viewBox="0 0 297 210" aria-hidden="true">
                <path d="M0 0H62L0 42Z" fill="#0b2a4a"/><path d="M62 0H73L0 50V42Z" fill="#38b6f1"/>
                <path d="M297 210H257L297 183Z" fill="#0b2a4a"/><path d="M257 210H246L297 175V183Z" fill="#38b6f1"/>
                <rect x="8" y="8" width="281" height="194" fill="none" stroke="#0c86d6" stroke-width=".5"/>
            </svg>

            <div class="content">
                <img class="logo" src="{{ asset('images/MySIFA.png') }}" alt="Logo MySIFA">
                <p class="company">{{ $company['name'] }}</p>
                <h1>SERTIFIKAT</h1>
                <p class="sub">Praktek Kerja Lapangan (PKL)</p>
                <p class="no">Nomor: {{ $intern->isPublished() ? $intern->certificate_number : '(diisi saat diterbitkan)' }}</p>

                <p class="given">Diberikan kepada</p>
                <p class="name" style="font-size: {{ $nameSize }}">{{ $intern->name }}</p>
                <p class="origin">
                    @if ($intern->student_number)NIM/NIS {{ $intern->student_number }}<br>@endif
                    {{ $intern->major ? $intern->major.', ' : '' }}{{ $intern->school }}
                </p>

                <p class="body">
                    telah menyelesaikan Praktek Kerja Lapangan di {{ $company['name'] }}@if ($intern->field) pada bidang {{ $intern->field }}@endif
                    mulai <b>{{ Payslip::formatDateId($intern->start_date) }}</b> sampai dengan <b>{{ Payslip::formatDateId($intern->end_date) }}</b> ({{ $intern->durationLabel() }})@if ($intern->predicate) dengan predikat <b>{{ $intern->predicate }}</b>@endif.
                </p>

                <div class="foot">
                    <div class="sign">
                        @if ($intern->mentor_name)
                            <p>Pembimbing Lapangan</p>
                            <div class="space"></div>
                            <p class="who">{{ $intern->mentor_name }}</p>
                            <p class="role">{{ $intern->mentor_title ?: 'Pembimbing' }}</p>
                        @endif
                    </div>
                    <div class="qr">
                        @if ($intern->isPublished())
                            <div id="cert-qr"></div>
                            <p>Pindai untuk memeriksa keaslian sertifikat</p>
                        @endif
                    </div>
                    <div class="sign">
                        <p>{{ $city }}, {{ Payslip::formatDateId($certDate) }}</p>
                        <div class="space"></div>
                        <p class="who">{{ $intern->signer_name }}</p>
                        <p class="role">{{ $intern->signer_title }}</p>
                    </div>
                </div>
            </div>
            @unless ($intern->isPublished()) <div class="draft">DRAF</div> @endunless
        </main>
    </div>

    @if ($intern->isPublished())
        <script>
            new QRCode(document.getElementById('cert-qr'), {
                text: @json(route('intern.verify', $intern->verification_token)),
                width: 240, height: 240, colorDark: '#0b2a4a', colorLight: '#ffffff',
            });
        </script>
    @endif
</body>
</html>
