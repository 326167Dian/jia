@extends('backend.layout')

@section('title', 'Pegawai')

@section('content')
    <div class="card">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <h5 class="mb-0">Daftar Pegawai</h5>
                <a href="{{ route('admin.employees.create') }}" class="btn btn-primary">
                    <i class="feather icon-plus"></i> Tambah Pegawai
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Pegawai</th>
                            <th>Jabatan</th>
                            <th>PTKP</th>
                            <th>No. HP</th>
                            <th class="text-end">Gaji Pokok</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($employees as $employee)
                            <tr>
                                <td><b>{{ $employee->employee_code }}</b></td>
                                <td>{{ $employee->name }}</td>
                                <td>{{ $employee->position }}</td>
                                <td>{{ $employee->ptkp_status }}</td>
                                <td>{{ $employee->phone ?: '-' }}</td>
                                <td class="text-end">Rp {{ number_format($employee->gaji_pokok, 0, ',', '.') }}</td>
                                <td>
                                    @if ($employee->is_active)
                                        <span class="badge bg-success">Aktif</span>
                                    @else
                                        <span class="badge bg-secondary">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('admin.employees.edit', $employee) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="feather icon-edit-2"></i> Edit
                                    </a>
                                    <form action="{{ route('admin.employees.destroy', $employee) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus pegawai ini? Jika sudah punya slip gaji, pegawai hanya dinonaktifkan.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="feather icon-trash-2"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted">Belum ada data pegawai.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
