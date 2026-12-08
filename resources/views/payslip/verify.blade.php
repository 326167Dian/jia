<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>Verifikasi Slip Gaji - MySIFA</title>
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

      @if ($slip)
        <div class="ico">✅</div>
        <h1 class="ok">Slip Gaji Terverifikasi Asli</h1>
        <div class="row-item"><span>No. Slip</span><span><b>{{ $slip->slip_number }}</b></span></div>
        <div class="row-item"><span>Nama Pegawai</span><span>{{ $slip->employee_name }}</span></div>
        <div class="row-item"><span>Jabatan</span><span>{{ $slip->position ?: '-' }}</span></div>
        <div class="row-item"><span>Periode</span><span>{{ $slip->periodLabel() }}</span></div>
        <div class="row-item"><span>Gaji Bersih</span><span><b>Rp {{ number_format($slip->net_pay, 0, ',', '.') }}</b></span></div>
        <div class="row-item"><span>Diterbitkan</span><span>{{ $slip->published_at?->format('d/m/Y') }}</span></div>
        <p class="desc">Slip gaji ini diterbitkan resmi oleh {{ config('payroll.company.name') }} dan tercatat di sistem MySIFA.</p>
      @else
        <div class="ico">❌</div>
        <h1 class="bad">Slip Gaji Tidak Ditemukan</h1>
        <p class="desc">Kode slip ini tidak cocok dengan data resmi di sistem MySIFA, atau slip telah dibatalkan. Mohon konfirmasi langsung ke {{ config('payroll.company.name') }}.</p>
      @endif
    </div>
  </div>
</body>
</html>
