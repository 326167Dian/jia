@extends('backend.layout')

@section('title', 'Edit Peserta PKL')

@section('content')
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.interns.update', $intern) }}">
                @csrf
                @method('PUT')
                @include('backend.interns._form')
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                <a href="{{ route('admin.interns.index') }}" class="btn btn-outline-secondary">Batal</a>
            </form>
        </div>
    </div>
@endsection
