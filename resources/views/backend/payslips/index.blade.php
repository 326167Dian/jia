@extends('backend.layout')

@section('title', 'Slip Gaji')

@php
    use App\Models\Payslip;
    $rupiah = fn ($v) => 'Rp '.number_format($v, 0, ',', '.');
@endphp

@section('content')
    <div class="card">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-end flex-wrap gap-3">
                <form method="GET" action="{{ route('admin.payslips.index') }}" class="d-flex align-items-end gap-2 flex-wrap">
                    <div>
                        <label class="form-label small mb-1">Periode</label>
                        <select name="bulan" class="form-control">
                            @foreach (Payslip::MONTHS as $num => $name)
                                <option value="{{ $num }}" {{ $month === $num ? 'selected' : '' }}>{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <input type="number" name="tahun" value="{{ $year }}" class="form-control" style="width:100px" min="2020" max="2100">
                    </div>
                    <button type="submit" class="btn btn-outline-primary"><i class="feather icon-filter"></i> Tampilkan</button>
                </form>

                <div class="d-flex gap-2 flex-wrap">
                    <form method="POST" action="{{ route('admin.payslips.generate') }}" onsubmit="return confirm('Buat slip draft {{ Payslip::MONTHS[$month] }} {{ $year }} untuk semua pegawai aktif yang belum punya slip?');">
                        @csrf
                        <input type="hidden" name="tahun" value="{{ $year }}">
                        <input type="hidden" name="bulan" value="{{ $month }}">
                        <button type="submit" class="btn btn-outline-primary" {{ $activeEmployees === 0 ? 'disabled' : '' }}>
                            <i class="feather icon-layers"></i> Generate Slip Periode Ini
                        </button>
                    </form>
                    <a href="{{ route('admin.payslips.create', ['tahun' => $year, 'bulan' => $month]) }}" class="btn btn-primary">
                        <i class="feather icon-plus"></i> Buat Slip Gaji
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-3 col-6">
            <div class="card"><div class="card-body">
                <div class="text-muted small">Jumlah Slip</div>
                <div class="fs-5 fw-bold">{{ $summary['count'] }} <small class="text-muted fw-normal fs-6">({{ $summary['published'] }} terbit)</small></div>
            </div></div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card"><div class="card-body">
                <div class="text-muted small">Total Pendapatan</div>
                <div class="fs-5 fw-bold text-success">{{ $rupiah($summary['earnings']) }}</div>
            </div></div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card"><div class="card-body">
                <div class="text-muted small">Total Potongan</div>
                <div class="fs-5 fw-bold text-danger">{{ $rupiah($summary['deductions']) }}</div>
            </div></div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card"><div class="card-body">
                <div class="text-muted small">Total Gaji Dibayar</div>
                <div class="fs-5 fw-bold text-primary">{{ $rupiah($summary['net']) }}</div>
            </div></div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h5 class="mb-3">Slip Gaji {{ Payslip::MONTHS[$month] }} {{ $year }}</h5>
            @if ($activeEmployees === 0)
                <div class="alert alert-info">Belum ada pegawai aktif. <a href="{{ route('admin.employees.create') }}">Tambahkan pegawai</a> terlebih dahulu.</div>
            @endif
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>No. Slip</th>
                            <th>Pegawai</th>
                            <th class="text-end">Pendapatan</th>
                            <th class="text-end">Potongan</th>
                            <th class="text-end">Take Home Pay</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($payslips as $slip)
                            <tr>
                                <td class="text-nowrap"><b>{{ $slip->slip_number }}</b></td>
                                <td>{{ $slip->employee_name }}<br><small class="text-muted">{{ $slip->employee_code }} · {{ $slip->position ?: '-' }}</small></td>
                                <td class="text-end text-nowrap">{{ $rupiah($slip->total_earnings) }}</td>
                                <td class="text-end text-nowrap">{{ $rupiah($slip->total_deductions) }}</td>
                                <td class="text-end text-nowrap fw-bold">{{ $rupiah($slip->net_pay) }}</td>
                                <td>
                                    @if ($slip->isPublished())
                                        <span class="badge bg-success">Terbit</span>
                                    @else
                                        <span class="badge bg-warning text-dark">Draft</span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('admin.payslips.show', $slip) }}" class="btn btn-sm btn-outline-primary" title="Lihat / Cetak"><i class="feather icon-printer"></i></a>
                                    <a href="{{ route('admin.payslips.edit', $slip) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="feather icon-edit-2"></i></a>
                                    <form action="{{ route('admin.payslips.publish', $slip) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm {{ $slip->isPublished() ? 'btn-outline-warning' : 'btn-outline-success' }}" title="{{ $slip->isPublished() ? 'Batalkan terbit' : 'Terbitkan' }}">
                                            <i class="feather {{ $slip->isPublished() ? 'icon-rotate-ccw' : 'icon-check-circle' }}"></i>
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.payslips.destroy', $slip) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus slip {{ $slip->slip_number }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"><i class="feather icon-trash-2"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted">Belum ada slip gaji untuk periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
