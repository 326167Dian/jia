@php
    use App\Models\Payslip;
    $rupiah = fn ($v) => 'Rp '.number_format($v, 0, ',', '.');
    // Komponen utama selalu tampil; komponen lain hanya jika ada nilainya
    $alwaysShow = ['gaji_pokok', 'tunjangan_transportasi', 'tunjangan_tempat_tinggal', 'bonus_pencapaian'];
    $earnings = collect(Payslip::EARNINGS)->keys()->filter(fn ($f) => in_array($f, $alwaysShow) || $slip->{$f} > 0);
    $deductions = collect(Payslip::DEDUCTIONS)->keys()->filter(fn ($f) => $slip->{$f} > 0);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Slip Gaji {{ $slip->employee_name }} - {{ $slip->periodLabel() }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f3f4f6; color: #1f2937; }
        .slip-card { position: relative; overflow: hidden; }
        .watermark {
            position: absolute; inset: 0; display: flex; align-items: center; justify-content: center;
            font-size: 140px; font-weight: 800; color: rgba(245, 158, 11, .12); transform: rotate(-30deg);
            pointer-events: none; letter-spacing: .1em;
        }
        .logo-badge {
            background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
            border-radius: 9999px; padding: 6px 20px; box-shadow: 0 4px 6px -1px rgba(0,0,0,.05);
        }
        @media print {
            body { background: #fff !important; padding: 0 !important; margin: 0 !important;
                   -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
            .no-print { display: none !important; }
            .slip-card { box-shadow: none !important; border: none !important; padding: 0 !important;
                         margin: 0 !important; max-width: 100% !important; width: 100% !important; }
            /* Slip dicetak di kertas A5 (148 x 210 mm), muat satu halaman */
            @page { size: A5 portrait; margin: 7mm 8mm; }
            .slip-card { zoom: .64; }
            .slip-card header { padding-bottom: 10px !important; gap: 8px !important; }
            .slip-card .logo-badge img { height: 60px !important; }
            .slip-card > section { margin-top: 10px !important; }
            .slip-card .sec-title { padding-top: 10px !important; padding-bottom: 10px !important; margin-top: 0 !important; }
            .slip-card .sec-detail { padding-top: 10px !important; }
            .slip-card .sec-verify { padding-top: 10px !important; }
            .slip-card .sig-gap { margin-bottom: 2.75rem !important; }
            .slip-card footer { margin-top: 12px !important; padding-top: 8px !important; }
        }
    </style>
</head>
<body class="py-8 px-4 sm:px-6 lg:px-8 min-h-screen flex flex-col items-center justify-start">

    <div class="no-print max-w-4xl w-full mb-4 flex flex-wrap items-center justify-between gap-4 bg-white p-4 rounded-xl shadow-sm border border-gray-200">
        <div class="flex items-center gap-2">
            @if ($slip->isPublished())
                <span class="inline-block w-3 h-3 bg-emerald-500 rounded-full"></span>
                <span class="text-sm font-medium text-gray-700">Slip resmi — diterbitkan {{ $slip->published_at?->format('d/m/Y H:i') }}</span>
            @else
                <span class="inline-block w-3 h-3 bg-amber-500 rounded-full animate-pulse"></span>
                <span class="text-sm font-medium text-gray-700">Draft — belum diterbitkan, QR belum bisa diverifikasi</span>
            @endif
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.payslips.index', ['tahun' => $slip->period_year, 'bulan' => $slip->period_month]) }}" class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg">&larr; Kembali</a>
            <a href="{{ route('admin.payslips.edit', $slip) }}" class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg">Edit</a>
            <form method="POST" action="{{ route('admin.payslips.publish', $slip) }}">
                @csrf
                @if ($slip->isPublished())
                    <button class="px-4 py-2 text-sm font-medium text-amber-800 bg-amber-100 hover:bg-amber-200 rounded-lg">Batalkan Terbit</button>
                @else
                    <button class="px-4 py-2 text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg">Terbitkan</button>
                @endif
            </form>
            <button onclick="window.print()" class="px-5 py-2 text-sm font-semibold text-white bg-sky-600 hover:bg-sky-700 rounded-lg shadow-md flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                Cetak / Simpan PDF
            </button>
        </div>
    </div>

    @if (session('success'))
        <div class="no-print max-w-4xl w-full mb-4 p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif

    <main class="slip-card bg-white max-w-4xl w-full p-8 sm:p-10 rounded-2xl shadow-xl border border-gray-100">
        @unless ($slip->isPublished())
            <div class="watermark">DRAFT</div>
        @endunless

        {{-- Kop --}}
        <header class="flex flex-row justify-between items-center pb-6 border-b-2 border-sky-600 gap-4">
            <div class="logo-badge">
                <img src="{{ asset('mysifa-ecommerce-site/assets/mysifa-logo-full.png') }}" alt="MySIFA" style="height:80px;width:auto;">
            </div>
            <div class="text-left md:text-right text-xs text-gray-600 space-y-0.5">
                <p class="font-bold text-sm text-gray-900 uppercase tracking-wide">{{ $company['name'] }}</p>
                <p class="italic font-medium text-sky-700">{{ $company['tagline'] }}</p>
                <p class="pt-1">{{ $company['address_line1'] }}</p>
                <p>{{ $company['address_line2'] }}</p>
            </div>
        </header>

        {{-- Judul --}}
        <section class="sec-title py-5 flex flex-col sm:flex-row justify-between items-start sm:items-end gap-2">
            <div>
                <h1 class="text-2xl font-extrabold text-gray-900 tracking-tight">SLIP GAJI</h1>
                <p class="text-sm font-semibold text-sky-700">Periode {{ $slip->periodLabel() }}</p>
            </div>
            <div class="text-left sm:text-right text-xs text-gray-500">
                <p>No. <span class="font-semibold text-gray-800">{{ $slip->slip_number }}</span></p>
                <p>Tanggal Bayar: <span class="font-semibold text-gray-800">{{ Payslip::formatDateId($slip->pay_date) }}</span></p>
            </div>
        </section>

        {{-- Data pegawai --}}
        <section class="grid grid-cols-2 gap-x-10 gap-y-1.5 text-sm bg-slate-50 rounded-xl p-5 border border-slate-100">
            <div class="flex"><span class="w-36 text-gray-500 shrink-0">Nama</span><span class="font-semibold">: {{ $slip->employee_name }}</span></div>
            <div class="flex"><span class="w-36 text-gray-500 shrink-0">ID Pegawai</span><span class="font-semibold">: {{ $slip->employee_code }}</span></div>
            <div class="flex"><span class="w-36 text-gray-500 shrink-0">Jabatan</span><span>: {{ $slip->position ?: '-' }}</span></div>
            <div class="flex"><span class="w-36 text-gray-500 shrink-0">Kehadiran</span><span>: {{ $slip->present_days }} / {{ $slip->working_days }} hari{{ $slip->overtime_hours > 0 ? ' · Lembur '.rtrim(rtrim(number_format($slip->overtime_hours, 2, ',', '.'), '0'), ',').' jam' : '' }}</span></div>
            @if ($employee?->bank_account_number)
                <div class="flex"><span class="w-36 text-gray-500 shrink-0">Ditransfer ke</span><span>: {{ $employee->bank_name }} {{ $employee->bank_account_number }} a.n. {{ $slip->employee_name }}</span></div>
            @endif
        </section>

        {{-- Rincian --}}
        <section class="sec-detail grid grid-cols-2 gap-6 pt-6">
            <div>
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b-2 border-emerald-600">
                            <th class="py-2 text-left font-bold text-emerald-700 uppercase tracking-wider text-xs">Pendapatan</th>
                            <th class="py-2 text-right font-bold text-emerald-700 uppercase tracking-wider text-xs">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($earnings as $field)
                            <tr>
                                <td class="py-2 pr-2">{{ $slip->earningLabel($field) }}</td>
                                <td class="py-2 text-right whitespace-nowrap">{{ $rupiah($slip->{$field}) }}</td>
                            </tr>
                        @endforeach
                        @foreach ($slip->earningItems() as $item)
                            <tr>
                                <td class="py-2 pr-2">{{ $item->name }}</td>
                                <td class="py-2 text-right whitespace-nowrap">{{ $rupiah($item->amount) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="border-t-2 border-gray-300">
                            <td class="py-2 font-bold">Total Pendapatan</td>
                            <td class="py-2 text-right font-bold whitespace-nowrap">{{ $rupiah($slip->total_earnings) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <div>
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b-2 border-rose-600">
                            <th class="py-2 text-left font-bold text-rose-700 uppercase tracking-wider text-xs">Potongan</th>
                            <th class="py-2 text-right font-bold text-rose-700 uppercase tracking-wider text-xs">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($deductions as $field)
                            <tr>
                                <td class="py-2 pr-2">{{ $slip->deductionLabel($field) }}</td>
                                <td class="py-2 text-right whitespace-nowrap">{{ $rupiah($slip->{$field}) }}</td>
                            </tr>
                        @endforeach
                        @foreach ($slip->deductionItems() as $item)
                            <tr>
                                <td class="py-2 pr-2">{{ $item->name }}</td>
                                <td class="py-2 text-right whitespace-nowrap">{{ $rupiah($item->amount) }}</td>
                            </tr>
                        @endforeach
                        @if ($deductions->isEmpty() && $slip->deductionItems()->isEmpty())
                            <tr><td colspan="2" class="py-2 text-gray-400 italic">Tidak ada potongan</td></tr>
                        @endif
                    </tbody>
                    <tfoot>
                        <tr class="border-t-2 border-gray-300">
                            <td class="py-2 font-bold">Total Potongan</td>
                            <td class="py-2 text-right font-bold whitespace-nowrap">{{ $rupiah($slip->total_deductions) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>

        {{-- Take home pay --}}
        <section class="mt-6 rounded-xl bg-sky-600 text-white p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <p class="text-xs uppercase tracking-widest text-sky-100 font-semibold">Gaji Bersih Diterima (Take Home Pay)</p>
                <p class="text-xs italic text-sky-100 mt-1">Terbilang: {{ $slip->netPayInWords() }}</p>
            </div>
            <p class="text-2xl sm:text-3xl font-extrabold whitespace-nowrap">{{ $rupiah($slip->net_pay) }}</p>
        </section>

        @if ($slip->notes)
            <section class="mt-5 text-xs text-gray-600">
                <span class="font-bold uppercase tracking-wider text-gray-800">Catatan:</span> {{ $slip->notes }}
            </section>
        @endif

        {{-- Tanda terima pegawai & verifikasi QR (pengganti tanda tangan penerbit) --}}
        <section class="sec-verify mt-8 pt-6 border-t border-gray-200 grid grid-cols-2 gap-8 items-end text-xs">
            <div class="text-center">
                <p class="text-gray-500">Bekasi, {{ Payslip::formatDateId($slip->pay_date) }}</p>
                <p class="sig-gap text-gray-500 mb-16">Diterima oleh,</p>
                <p class="font-bold text-gray-900 border-t border-gray-400 pt-1 mx-8">{{ $slip->employee_name }}</p>
                <p class="text-gray-500">{{ $slip->position ?: 'Pegawai' }}</p>
            </div>
            <div class="flex justify-end">
                <div class="text-center">
                    <p class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider mb-2">Verifikasi Keaslian Slip Gaji</p>
                    <div id="slip-qr" class="inline-block p-2 bg-white border border-gray-200 rounded-lg"></div>
                    <p class="text-[10px] text-gray-500 mt-2 max-w-[170px] leading-snug">Pindai kode ini untuk memastikan slip gaji ini tercatat resmi di sistem MySIFA</p>
                </div>
            </div>
        </section>

        <footer class="mt-8 pt-4 border-t border-dashed border-gray-200 text-center text-[10px] text-gray-400 leading-relaxed">
            Slip gaji ini diterbitkan secara elektronik oleh {{ $company['name'] }} dan sah tanpa tanda tangan basah pihak perusahaan.<br>
            Keaslian dokumen dapat diverifikasi melalui kode QR di atas. Dokumen ini bersifat <b>RAHASIA</b> dan hanya untuk pegawai yang bersangkutan.
        </footer>
    </main>

    <script>
        new QRCode(document.getElementById('slip-qr'), {
            text: @json(route('payslip.verify', $slip->verification_token)),
            width: 90,
            height: 90,
            colorDark: '#1f2937',
            colorLight: '#ffffff',
        });
    </script>
</body>
</html>
