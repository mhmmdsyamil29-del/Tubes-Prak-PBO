@extends('layouts.app')

@section('title', 'E-Ticket')

@section('content')
    <div class="card mx-auto text-center" style="max-width: 420px">
        <div class="card-header text-white py-3" style="background: var(--brand-dark)">
            <div class="small text-uppercase">E-Ticket · {{ $ticket->category->name }}</div>
            <h1 class="h5 mb-0">{{ $ticket->event->title }}</h1>
        </div>
        <div class="card-body">
            <p class="mb-1">{{ $ticket->event->starts_at->translatedFormat('l, d F Y — H:i') }}</p>
            <p class="text-muted">{{ $ticket->event->venue }}, {{ $ticket->event->city }}</p>

            <div id="qr" class="d-flex justify-content-center my-3 p-3 bg-white"></div>

            <div class="ticket-code fw-bold">{{ $ticket->code }}</div>
            <div>{{ $ticket->holder_name }}</div>

            @if ($ticket->checked_in_at)
                <div class="badge text-bg-secondary mt-2">Sudah check-in {{ $ticket->checked_in_at->translatedFormat('d M Y H:i') }}</div>
            @else
                <p class="small text-muted mt-2 mb-0">Berlaku untuk 1 orang, 1 kali masuk. Jangan bagikan QR ini.</p>
            @endif
        </div>
        <div class="card-footer no-print">
            <button class="btn btn-outline-primary btn-sm" onclick="window.print()">Cetak / Simpan PDF</button>
            <a class="btn btn-link btn-sm" href="{{ route('orders.show', $ticket->order) }}">Kembali ke pesanan</a>
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    new QRCode(document.getElementById('qr'), {
        text: @json($ticket->code),
        width: 220,
        height: 220,
        correctLevel: QRCode.CorrectLevel.M,
    });
</script>
@endpush
