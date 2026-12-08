@php
    $e = $employee ?? null;
    $rp = fn ($field) => number_format((int) old($field, $e->{$field} ?? 0), 0, ',', '.');
@endphp

<div class="row">
    <div class="col-md-3">
        <div class="form-group mb-3">
            <label class="form-label">Kode Pegawai</label>
            <input type="text" name="employee_code" value="{{ old('employee_code', $e->employee_code ?? $nextCode ?? '') }}" class="form-control @error('employee_code') is-invalid @enderror" style="text-transform:uppercase" required>
            @error('employee_code') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>
    <div class="col-md-5">
        <div class="form-group mb-3">
            <label class="form-label">Nama Pegawai</label>
            <input type="text" name="name" value="{{ old('name', $e->name ?? '') }}" class="form-control @error('name') is-invalid @enderror" required>
            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group mb-3">
            <label class="form-label">Jabatan</label>
            <input type="text" name="position" value="{{ old('position', $e->position ?? '') }}" class="form-control @error('position') is-invalid @enderror" placeholder="mis. Programmer, Admin, Marketing" required>
            @error('position') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group mb-3">
            <label class="form-label">Status PTKP</label>
            <select name="ptkp_status" class="form-control" required>
                @foreach (\App\Models\Employee::PTKP_LABELS as $key => $label)
                    <option value="{{ $key }}" {{ old('ptkp_status', $e->ptkp_status ?? 'TK/0') === $key ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            <div class="form-text">Untuk perhitungan PPh 21 otomatis.</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group mb-3">
            <label class="form-label">No. HP / WhatsApp</label>
            <input type="text" name="phone" value="{{ old('phone', $e->phone ?? '') }}" class="form-control">
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group mb-3">
            <label class="form-label">Bank</label>
            <input type="text" name="bank_name" value="{{ old('bank_name', $e->bank_name ?? '') }}" class="form-control" placeholder="mis. BCA">
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group mb-3">
            <label class="form-label">No. Rekening</label>
            <input type="text" name="bank_account_number" value="{{ old('bank_account_number', $e->bank_account_number ?? '') }}" class="form-control">
        </div>
    </div>
</div>

<h6 class="text-muted text-uppercase mb-1 mt-2" style="letter-spacing:.05em">Gaji Bawaan</h6>
<p class="text-muted small mb-3">Otomatis terisi setiap kali membuat slip gaji pegawai ini (tetap bisa diubah per slip).</p>
<div class="row">
    @foreach (\App\Models\Employee::DEFAULT_COMPONENTS as $field)
        <div class="col-md-4">
            <div class="form-group mb-3">
                <label class="form-label">{{ \App\Models\Payslip::EARNINGS[$field] }}</label>
                <div class="input-group">
                    <span class="input-group-text">Rp</span>
                    <input type="text" inputmode="numeric" name="{{ $field }}" value="{{ $rp($field) }}" class="form-control rupiah @error($field) is-invalid @enderror">
                </div>
                @error($field) <div class="text-danger small">{{ $message }}</div> @enderror
            </div>
        </div>
    @endforeach
</div>

<div class="form-check form-switch mb-2">
    <input class="form-check-input" type="checkbox" name="ikut_bpjs" id="ikut_bpjs" value="1" {{ old('ikut_bpjs', $e->ikut_bpjs ?? true) ? 'checked' : '' }}>
    <label class="form-check-label" for="ikut_bpjs">Ikut BPJS (iuran pegawai dipotong otomatis)</label>
</div>
<div class="form-check form-switch mb-4">
    <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', $e->is_active ?? true) ? 'checked' : '' }}>
    <label class="form-check-label" for="is_active">Pegawai Aktif</label>
</div>

@push('scripts')
    @include('backend.payslips._rupiah-script')
@endpush
