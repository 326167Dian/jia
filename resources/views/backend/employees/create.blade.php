@extends('backend.layout')

@section('title', 'Tambah Pegawai')

@section('content')
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.employees.store') }}">
                @csrf
                @include('backend.employees._form', ['employee' => null])
                <button type="submit" class="btn btn-primary">Simpan</button>
                <a href="{{ route('admin.employees.index') }}" class="btn btn-outline-secondary">Batal</a>
            </form>
        </div>
    </div>
@endsection
