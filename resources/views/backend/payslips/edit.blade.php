@extends('backend.layout')

@section('title', 'Edit Slip Gaji '.$payslip->slip_number)

@section('content')
    @if ($payslip->isPublished())
        <div class="alert alert-warning">Slip ini sudah <b>diterbitkan</b>. Perubahan nominal akan langsung terlihat di halaman verifikasi QR.</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">Periksa kembali isian: {{ $errors->first() }}</div>
    @endif
    <form method="POST" action="{{ route('admin.payslips.update', $payslip) }}">
        @csrf
        @method('PUT')
        @include('backend.payslips._form')
    </form>
@endsection
