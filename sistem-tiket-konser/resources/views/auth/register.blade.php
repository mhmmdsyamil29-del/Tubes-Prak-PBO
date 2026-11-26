@extends('layouts.app')

@section('title', 'Daftar')

@section('content')
    <div class="card mx-auto" style="max-width: 460px">
        <div class="card-body p-4">
            <h1 class="h4 mb-3">Buat Akun</h1>
            <form method="POST" action="{{ route('register.store') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="name">Nama lengkap</label>
                    <input id="name" name="name" value="{{ old('name') }}" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="phone">No. HP (opsional)</label>
                    <input id="phone" name="phone" value="{{ old('phone') }}" class="form-control">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Password (min. 8 karakter)</label>
                    <input id="password" type="password" name="password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password_confirmation">Ulangi password</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" required>
                </div>
                <button class="btn btn-primary w-100">Daftar</button>
            </form>
        </div>
    </div>
@endsection
