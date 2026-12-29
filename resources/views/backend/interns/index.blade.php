@extends('backend.layout')

@section('title', 'Peserta PKL')

@section('content')
    <div class="card">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <h5 class="mb-0">Daftar Peserta PKL</h5>
                <a href="{{ route('admin.interns.create') }}" class="btn btn-primary">
                    <i class="feather icon-plus"></i> Tambah Peserta
                </a>
            </div>
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-5">
                    <input type="search" name="q" value="{{ $search }}" class="form-control" placeholder="Cari nama, sekolah, NIM/NIS, atau no. sertifikat" aria-label="Cari peserta">
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-control" aria-label="Status">
                        <option value="">Semua status</option>
                        @foreach (\App\Models\Intern::STATUSES as $key => $label)
                            <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-auto">
                    <button class="btn btn-outline-primary">Tampilkan</button>
                </div>
            </form>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Nama Peserta</th>
                            <th>Asal Sekolah / Kampus</th>
                            <th>Periode PKL</th>
                            <th>Status</th>
                            <th>Sertifikat</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($interns as $intern)
                            <tr>
                                <td><b>{{ $intern->name }}</b>@if ($intern->student_number)<br><small class="text-muted">{{ $intern->student_number }}</small>@endif</td>
                                <td>{{ $intern->school }}@if ($intern->major)<br><small class="text-muted">{{ $intern->major }}</small>@endif</td>
                                <td>{{ $intern->periodLabel() }}<br><small class="text-muted">{{ $intern->durationLabel() }}</small></td>
                                <td><span class="badge bg-{{ ['aktif' => 'primary', 'selesai' => 'success', 'berhenti' => 'secondary'][$intern->status] ?? 'secondary' }}">{{ \App\Models\Intern::STATUSES[$intern->status] ?? $intern->status }}</span></td>
                                <td>
                                    @if ($intern->isPublished())
                                        {{ $intern->certificate_number }}
                                    @elseif ($intern->isFinished())
                                        <span class="text-muted">Belum terbit</span>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    @if ($intern->isFinished())
                                        <a href="{{ route('admin.interns.show', $intern) }}" class="btn btn-sm btn-outline-success">
                                            <i class="feather icon-award"></i> Sertifikat
                                        </a>
                                    @endif
                                    @unless ($intern->isPublished())
                                        <a href="{{ route('admin.interns.edit', $intern) }}" class="btn btn-sm btn-outline-primary">
                                            <i class="feather icon-edit-2"></i> Edit
                                        </a>
                                        <form action="{{ route('admin.interns.destroy', $intern) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus data peserta PKL ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Hapus"><i class="feather icon-trash-2"></i></button>
                                        </form>
                                    @endunless
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted">{{ $search !== '' || $status ? 'Tidak ada peserta yang cocok.' : 'Belum ada data peserta PKL.' }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $interns->links('pagination::bootstrap-5') }}
        </div>
    </div>
@endsection
