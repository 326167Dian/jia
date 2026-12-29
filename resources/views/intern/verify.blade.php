<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>Verifikasi Sertifikat PKL - MySIFA</title>
  <link rel="icon" href="{{ asset('mysifa-ecommerce-site/assets/mysifa-logo-full.png') }}">
  <link rel="stylesheet" href="{{ asset('mysifa-ecommerce-site/css/style.css') }}">
  <style>
    body{background:linear-gradient(135deg,#dff3ff,#eafcff 45%,#f7fbff);min-height:100vh}
    .wrap{max-width:480px;margin:50px auto;padding:0 16px;text-align:center}
    .box{background:#fff;border-radius:22px;box-shadow:var(--shadow);padding:34px 28px}
    .ico{font-size:56px}
    h1{font-size:20px;margin:10px 0 18px}
    h1.ok{color:#047857}
    h1.bad{color:#be123c}
    .row-item{display:flex;justify-content:space-between;gap:12px;border-bottom:1px dashed #eaf2fb;padding:9px 0;font-size:14px;text-align:left}
    .row-item span:first-child{color:var(--muted)}
    .row-item span:last-child{text-align:right}
    p.desc{color:var(--muted);line-height:1.7;margin-top:14px}
    .logo{height:50px;margin-bottom:14px}
  </style>
</head>
<body>
  <div class="wrap">
    <div class="box">
      <img src="{{ asset('mysifa-ecommerce-site/assets/mysifa-logo-full.png') }}" alt="MySIFA" class="logo">

      @if ($intern)
        <div class="ico">✅</div>
        <h1 class="ok">Sertifikat PKL Terverifikasi Asli</h1>
        <div class="row-item"><span>No. Sertifikat</span><span><b>{{ $intern->certificate_number }}</b></span></div>
        <div class="row-item"><span>Nama Peserta</span><span><b>{{ $intern->name }}</b></span></div>
        <div class="row-item"><span>Asal</span><span>{{ $intern->school }}</span></div>
        <div class="row-item"><span>Periode PKL</span><span>{{ $intern->periodLabel() }}</span></div>
        <div class="row-item"><span>Diketahui oleh</span><span>{{ $intern->signer_name }}<br>{{ $intern->signer_title }}</span></div>
        <div class="row-item"><span>Tanggal Sertifikat</span><span>{{ \App\Models\Payslip::formatDateId($intern->certificate_date) }}</span></div>
        @if ($intern->isRevised())
          <div class="row-item"><span>Terakhir diperbarui</span><span>{{ \App\Models\Payslip::formatDateId($intern->updated_at->timezone(\App\Models\Intern::TIMEZONE)) }}</span></div>
        @endif
        <p class="desc">Sertifikat ini diterbitkan resmi oleh {{ config('payroll.company.name') }} dan tercatat di sistem MySIFA.</p>
      @else
        <div class="ico">❌</div>
        <h1 class="bad">Sertifikat Tidak Ditemukan</h1>
        <p class="desc">Kode ini tidak cocok dengan data resmi di sistem MySIFA, atau sertifikatnya telah dibatalkan. Mohon konfirmasi langsung ke {{ config('payroll.company.name') }}.</p>
      @endif
    </div>
  </div>
</body>
</html>
