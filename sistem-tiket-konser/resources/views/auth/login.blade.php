@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
    <div class="card mx-auto" style="max-width: 420px">
        <div class="card-body p-4">
            <h1 class="h4 mb-3">Masuk</h1>
            <form method="POST" action="{{ route('login.store') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control" required autofocus>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Password</label>
                    <input id="password" type="password" name="password" class="form-control" required>
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1">
                    <label class="form-check-label" for="remember">Ingat saya</label>
                </div>
                <button class="btn btn-primary w-100">Masuk</button>
            </form>
            <p class="small mt-3 mb-0">Belum punya akun? <a href="{{ route('register') }}">Daftar</a></p>
        </div>
    </div>
@endsection
