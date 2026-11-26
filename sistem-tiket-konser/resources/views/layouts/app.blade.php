<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Beranda') — TiketKonser</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/css/bootstrap.min.css">
    <style>
        :root { --brand: #6d28d9; --brand-dark: #1e1b4b; }
        body { background: #f6f5fb; }
        .navbar-brand-bg { background: var(--brand-dark); }
        .btn-primary { --bs-btn-bg: var(--brand); --bs-btn-border-color: var(--brand); --bs-btn-hover-bg: #5b21b6; --bs-btn-hover-border-color: #5b21b6; --bs-btn-active-bg: #4c1d95; --bs-btn-disabled-bg: #a78bfa; --bs-btn-disabled-border-color: #a78bfa; }
        .hero { background: linear-gradient(120deg, var(--brand-dark), var(--brand)); color: #fff; border-radius: 1rem; }
        .poster { height: 190px; object-fit: cover; width: 100%; }
        .poster-empty { background: linear-gradient(135deg, #4c1d95, #db2777); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 1.4rem; text-align: center; padding: 1rem; }
        .card { border: 0; box-shadow: 0 2px 10px rgba(30, 27, 75, .07); }
        .ticket-code { font-family: ui-monospace, Menlo, Consolas, monospace; letter-spacing: .04em; word-break: break-all; }
        @media print { .no-print { display: none !important; } body { background: #fff; } }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark navbar-brand-bg no-print">
    <div class="container">
        <a class="navbar-brand fw-bold" href="{{ route('home') }}">🎫 TiketKonser</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-label="Menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="{{ route('home') }}">Event</a></li>
                @auth
                    <li class="nav-item"><a class="nav-link" href="{{ route('orders.index') }}">Pesanan Saya</a></li>
                    @if (auth()->user()->isAdmin())
                        <li class="nav-item"><a class="nav-link" href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('admin.events.index') }}">Kelola Event</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('admin.orders.index') }}">Kelola Pesanan</a></li>
                    @endif
                    @if (auth()->user()->isStaff())
                        <li class="nav-item"><a class="nav-link" href="{{ route('gate.index') }}">Gate Check-in</a></li>
                    @endif
                @endauth
            </ul>
            <div class="d-flex gap-2 align-items-center">
                @auth
                    <span class="text-white-50 small">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn btn-sm btn-outline-light">Keluar</button>
                    </form>
                @else
                    <a class="btn btn-sm btn-outline-light" href="{{ route('login') }}">Masuk</a>
                    <a class="btn btn-sm btn-light" href="{{ route('register') }}">Daftar</a>
                @endauth
            </div>
        </div>
    </div>
</nav>

<main class="container py-4">
    @if (session('success'))
        <div class="alert alert-success no-print">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger no-print">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger no-print">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('content')
</main>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
