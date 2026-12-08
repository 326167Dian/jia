@extends('backend.layout')

@section('title', 'Buat Slip Gaji')

@section('content')
    @if ($errors->any())
        <div class="alert alert-danger">Periksa kembali isian: {{ $errors->first() }}</div>
    @endif
    <form method="POST" action="{{ route('admin.payslips.store') }}">
        @csrf
        @include('backend.payslips._form')
    </form>
@endsection
