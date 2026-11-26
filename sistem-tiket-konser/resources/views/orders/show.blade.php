@extends('layouts.app')

@section('title', 'Pesanan '.$order->code)

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">Pesanan <span class="ticket-code">{{ $order->code }}</span></h1>
        <span class="badge fs-6 text-bg-{{ $order->status->badge() }}">{{ $order->status->label() }}</span>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-body">
                    <h2 class="h5">{{ $order->event->title }}</h2>
                    <p class="text-muted">{{ $order->event->starts_at->translatedFormat('d F Y, H:i') }} · {{ $order->event->venue }}, {{ $order->event->city }}</p>
                    <table class="table mb-0">
                        <thead><tr><th>Kategori</th><th>Jumlah</th><th class="text-end">Subtotal</th></tr></thead>
                        <tbody>
                        @foreach ($order->items as $item)
                            <tr>
                                <td>{{ $item->category->name }}</td>
                                <td>{{ $item->quantity }} × @rupiah($item->unit_price)</td>
                                <td class="text-end">@rupiah($item->subtotal)</td>
                            </tr>
                        @endforeach
                        </tbody>
                        <tfoot><tr><th colspan="2">Total</th><th class="text-end">@rupiah($order->total_amount)</th></tr></tfoot>
                    </table>
                </div>
            </div>

            @if ($order->tickets->isNotEmpty())
                <div class="card mt-4">
                    <div class="card-body">
                        <h2 class="h5">E-Ticket</h2>
                        @foreach ($order->tickets as $ticket)
                            <div class="d-flex justify-content-between align-items-center border-bottom py-2 gap-2">
                                <div>
                                    <div class="fw-semibold">{{ $ticket->category->name }}</div>
                                    <div class="small ticket-code">{{ $ticket->code }}</div>
                                </div>
                                <a class="btn btn-sm btn-primary" href="{{ route('tickets.show', $ticket) }}">Lihat QR</a>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <div class="col-lg-5">
            @if ($order->event->status === \App\Enums\EventStatus::Cancelled)
                <div class="alert alert-danger">Event ini dibatalkan. Jangan lakukan pembayaran. Jika sudah membayar, hubungi promotor untuk pengembalian dana.</div>
            @elseif ($order->status === \App\Enums\OrderStatus::Pending)
                <div class="card">
                    <div class="card-body">
                        <h2 class="h5">Pembayaran</h2>
                        @if ($order->admin_note)
                            <div class="alert alert-danger">Bukti sebelumnya ditolak: {{ $order->admin_note }}</div>
                        @endif
                        <p>Transfer <strong>@rupiah($order->total_amount)</strong> ke:</p>
                        <div class="bg-light rounded p-3 mb-3">
                            {{ config('ticketing.bank.name') }}<br>
                            <strong class="ticket-code">{{ config('ticketing.bank.account') }}</strong><br>
                            a.n. {{ config('ticketing.bank.holder') }}
                        </div>
                        <p class="small">Batas bayar: <strong>{{ $order->expires_at->translatedFormat('d F Y, H:i') }}</strong></p>

                        <form method="POST" action="{{ route('orders.proof.store', $order) }}" enctype="multipart/form-data">
                            @csrf
                            <label class="form-label" for="payment_proof">Bukti transfer (JPG/PNG/PDF, maks. 2 MB)</label>
                            <input id="payment_proof" type="file" name="payment_proof" class="form-control mb-2" accept=".jpg,.jpeg,.png,.pdf" required>
                            <button class="btn btn-primary w-100">Kirim Bukti</button>
                        </form>

                        <form method="POST" action="{{ route('orders.cancel', $order) }}" class="mt-2" onsubmit="return confirm('Batalkan pesanan ini?')">
                            @csrf
                            <button class="btn btn-link text-danger w-100">Batalkan pesanan</button>
                        </form>
                    </div>
                </div>
            @elseif ($order->status === \App\Enums\OrderStatus::WaitingVerification)
                <div class="alert alert-info">
                    Bukti pembayaran sedang diverifikasi admin.
                    <a href="{{ route('orders.proof.show', $order) }}" target="_blank" rel="noopener">Lihat bukti</a>
                </div>
            @elseif ($order->status === \App\Enums\OrderStatus::Paid)
                <div class="alert alert-success">Pembayaran lunas pada {{ $order->paid_at->translatedFormat('d F Y, H:i') }}. Tunjukkan QR di gate.</div>
            @else
                <div class="alert alert-secondary">Pesanan ini sudah {{ strtolower($order->status->label()) }}.</div>
            @endif
        </div>
    </div>
@endsection
