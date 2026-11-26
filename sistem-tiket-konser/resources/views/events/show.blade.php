@extends('layouts.app')

@section('title', $event->title)

@section('content')
    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card overflow-hidden">
                @if ($event->posterUrl())
                    <img src="{{ $event->posterUrl() }}" alt="Poster {{ $event->title }}" class="img-fluid">
                @else
                    <div class="poster poster-empty">{{ $event->artist }}</div>
                @endif
                <div class="card-body">
                    <h1 class="h3">{{ $event->title }}</h1>
                    <p class="mb-1">🎤 {{ $event->artist }}</p>
                    <p class="mb-1">📅 {{ $event->starts_at->translatedFormat('l, d F Y — H:i') }}</p>
                    <p>📍 {{ $event->venue }}, {{ $event->city }}</p>
                    <p class="text-muted mb-0" style="white-space: pre-line">{{ $event->description }}</p>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card">
                <div class="card-body">
                    <h2 class="h5">Pilih Tiket</h2>
                    <p class="small text-muted">Maksimal {{ $event->max_per_user }} tiket per akun.</p>

                    @unless ($event->isOnSale())
                        <div class="alert alert-secondary">Penjualan tiket tidak tersedia ({{ $event->status->label() }}).</div>
                    @endunless

                    <form method="POST" action="{{ route('orders.store', $event) }}">
                        @csrf
                        @forelse ($event->categories as $category)
                            @php
                                $buyable = $event->isOnSale() && $category->isWithinSalesPeriod() && $category->available() > 0;
                            @endphp
                            <div class="border rounded p-3 mb-2 d-flex justify-content-between align-items-center gap-3">
                                <div>
                                    <div class="fw-semibold">{{ $category->name }}</div>
                                    <div>@rupiah($category->price)</div>
                                    <div class="small text-muted">
                                        @if ($category->available() === 0)
                                            <span class="text-danger fw-semibold">Habis</span>
                                        @elseif (! $category->isWithinSalesPeriod())
                                            Di luar periode penjualan
                                        @else
                                            Sisa {{ $category->available() }} tiket
                                        @endif
                                    </div>
                                </div>
                                <input type="number" class="form-control qty" style="max-width: 90px"
                                       name="quantities[{{ $category->id }}]"
                                       value="{{ old('quantities.'.$category->id, 0) }}"
                                       min="0" max="{{ min($event->max_per_user, $category->available()) }}"
                                       data-price="{{ $category->price }}"
                                       aria-label="Jumlah tiket {{ $category->name }}"
                                       @disabled(! $buyable)>
                            </div>
                        @empty
                            <p class="text-muted">Kategori tiket belum tersedia.</p>
                        @endforelse

                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <div>Total: <strong id="total">Rp 0</strong></div>
                            @auth
                                <button class="btn btn-primary" @disabled(! $event->isOnSale())>Pesan Sekarang</button>
                            @else
                                <a class="btn btn-primary" href="{{ route('login') }}">Masuk untuk memesan</a>
                            @endauth
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    // Hanya pratinjau; total sebenarnya selalu dihitung ulang di server.
    const inputs = document.querySelectorAll('.qty');
    const updateTotal = () => {
        let total = 0;
        inputs.forEach((el) => total += (parseInt(el.value, 10) || 0) * Number(el.dataset.price));
        document.getElementById('total').textContent = 'Rp ' + total.toLocaleString('id-ID');
    };
    inputs.forEach((el) => el.addEventListener('input', updateTotal));
    updateTotal();
</script>
@endpush
