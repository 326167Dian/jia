@extends('backend.layout')

@section('title', 'Tambah Peserta PKL')

@section('content')
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.interns.store') }}">
                @csrf
                @include('backend.interns._form')
                <button type="submit" class="btn btn-primary">Simpan</button>
                <a href="{{ route('admin.interns.index') }}" class="btn btn-outline-secondary">Batal</a>
            </form>
        </div>
    </div>
@endsection
