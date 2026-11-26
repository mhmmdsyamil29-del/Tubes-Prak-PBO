@extends('layouts.app')

@section('title', 'Konser Mendatang')

@section('content')
    <div class="hero p-4 p-md-5 mb-4">
        <h1 class="fw-bold">Temukan konsermu berikutnya</h1>
        <p class="mb-4 text-white-50">Pesan tiket online, dapatkan e-ticket QR, langsung masuk di gate.</p>
        <form method="GET" action="{{ route('home') }}" class="row g-2">
            <div class="col-md-6">
                <input type="search" name="q" value="{{ $search }}" class="form-control" placeholder="Cari judul, artis, atau kota">
            </div>
            <div class="col-auto"><button class="btn btn-light">Cari</button></div>
        </form>
    </div>

    <div class="row g-4">
        @forelse ($events as $event)
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 overflow-hidden">
                    @if ($event->posterUrl())
                        <img src="{{ $event->posterUrl() }}" alt="Poster {{ $event->title }}" class="poster">
                    @else
                        <div class="poster poster-empty">{{ $event->artist }}</div>
                    @endif
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title">{{ $event->title }}</h5>
                        <div class="text-muted small mb-2">
                            📅 {{ $event->starts_at->translatedFormat('d F Y, H:i') }}<br>
                            📍 {{ $event->venue }}, {{ $event->city }}
                        </div>
                        <div class="mt-auto d-flex justify-content-between align-items-center">
                            <strong>
                                @if ($event->categories_min_price !== null)
                                    Mulai @rupiah($event->categories_min_price)
                                @else
                                    Segera hadir
                                @endif
                            </strong>
                            <a href="{{ route('events.show', $event) }}" class="btn btn-primary btn-sm">Lihat Tiket</a>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12 text-center text-muted py-5">Belum ada event yang sesuai.</div>
        @endforelse
    </div>

    <div class="mt-4">{{ $events->links() }}</div>
@endsection
