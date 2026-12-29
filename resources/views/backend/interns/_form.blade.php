@php
    use App\Models\Intern;
    $val = fn ($field) => old($field, $intern->{$field} ?? '');
    $tgl = fn ($field) => old($field, optional($intern->{$field})->format('Y-m-d'));
@endphp

@if ($errors->any())
    <div class="alert alert-danger">Data belum tersimpan. Periksa isian yang ditandai merah.</div>
@endif

@if ($intern->isPublished())
    <div class="alert alert-warning">Sertifikat <b>{{ $intern->certificate_number }}</b> sudah terbit. Perubahan di sini langsung berlaku di sertifikat dan halaman QR, jadi cetak ulang setelah menyimpan.</div>
@endif

<h6 class="text-muted text-uppercase mb-3" style="letter-spacing:.05em">Data Peserta</h6>
<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label" for="name">Nama Lengkap</label>
        <input type="text" id="name" name="name" value="{{ $val('name') }}" class="form-control @error('name') is-invalid @enderror" required>
        <div class="form-text">Tulis persis seperti yang ingin tercetak di sertifikat.</div>
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label" for="student_number">NIM / NIS</label>
        <input type="text" id="student_number" name="student_number" value="{{ $val('student_number') }}" class="form-control @error('student_number') is-invalid @enderror">
        @error('student_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label" for="phone">No. HP / WhatsApp</label>
        <input type="text" id="phone" name="phone" value="{{ $val('phone') }}" class="form-control @error('phone') is-invalid @enderror">
        @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label" for="school">Asal Sekolah / Kampus</label>
        <input type="text" id="school" name="school" value="{{ $val('school') }}" class="form-control @error('school') is-invalid @enderror" required>
        @error('school') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label" for="major">Jurusan / Program Studi</label>
        <input type="text" id="major" name="major" value="{{ $val('major') }}" class="form-control @error('major') is-invalid @enderror">
        @error('major') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<h6 class="text-muted text-uppercase mb-3 mt-2" style="letter-spacing:.05em">Pelaksanaan PKL</h6>
<div class="row">
    <div class="col-md-3 mb-3">
        <label class="form-label" for="start_date">Tanggal Mulai</label>
        <input type="date" id="start_date" name="start_date" value="{{ $tgl('start_date') }}" class="form-control @error('start_date') is-invalid @enderror" required>
        @error('start_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label" for="end_date">Tanggal Selesai</label>
        <input type="date" id="end_date" name="end_date" value="{{ $tgl('end_date') }}" class="form-control @error('end_date') is-invalid @enderror" required>
        @error('end_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label" for="status">Status</label>
        <select id="status" name="status" class="form-control @error('status') is-invalid @enderror" required>
            @foreach (Intern::STATUSES as $key => $label)
                <option value="{{ $key }}" @selected($val('status') === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <div class="form-text">Sertifikat bisa dibuat setelah status Selesai.</div>
        @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label" for="predicate">Predikat</label>
        <select id="predicate" name="predicate" class="form-control @error('predicate') is-invalid @enderror">
            <option value="">Tidak dicantumkan</option>
            @foreach (Intern::PREDICATES as $label)
                <option value="{{ $label }}" @selected($val('predicate') === $label)>{{ $label }}</option>
            @endforeach
        </select>
        @error('predicate') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label" for="field">Bidang / Divisi</label>
        <input type="text" id="field" name="field" value="{{ $val('field') }}" class="form-control @error('field') is-invalid @enderror" placeholder="mis. Pengembangan Perangkat Lunak">
        @error('field') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label" for="mentor_name">Nama Pembimbing Lapangan</label>
        <input type="text" id="mentor_name" name="mentor_name" value="{{ $val('mentor_name') }}" class="form-control @error('mentor_name') is-invalid @enderror">
        <div class="form-text">Untuk arsip, tidak dicetak di sertifikat.</div>
        @error('mentor_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label" for="mentor_title">Jabatan Pembimbing</label>
        <input type="text" id="mentor_title" name="mentor_title" value="{{ $val('mentor_title') }}" class="form-control @error('mentor_title') is-invalid @enderror" placeholder="mis. Kepala Divisi IT">
        @error('mentor_title') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<h6 class="text-muted text-uppercase mb-3 mt-2" style="letter-spacing:.05em">Sertifikat</h6>
<div class="row">
    <div class="col-md-3 mb-3">
        <label class="form-label" for="certificate_date">Tanggal Sertifikat</label>
        <input type="date" id="certificate_date" name="certificate_date" value="{{ $tgl('certificate_date') }}" class="form-control @error('certificate_date') is-invalid @enderror">
        <div class="form-text">Kosong = tanggal saat diterbitkan.</div>
        @error('certificate_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-5 mb-3">
        <label class="form-label" for="signer_name">Diketahui oleh (Nama)</label>
        <input type="text" id="signer_name" name="signer_name" value="{{ $val('signer_name') }}" class="form-control @error('signer_name') is-invalid @enderror" required>
        <div class="form-text">Pejabat yang benar-benar mengetahui dan menyetujui PKL peserta ini. Tercetak di sebelah QR.</div>
        @error('signer_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label" for="signer_title">Jabatan</label>
        <input type="text" id="signer_title" name="signer_title" value="{{ $val('signer_title') }}" class="form-control @error('signer_title') is-invalid @enderror" required>
        @error('signer_title') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-12 mb-4">
        <label class="form-label" for="notes">Catatan Internal</label>
        <textarea id="notes" name="notes" rows="2" class="form-control @error('notes') is-invalid @enderror">{{ $val('notes') }}</textarea>
        <div class="form-text">Tidak dicetak di sertifikat.</div>
        @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>
