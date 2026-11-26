@extends('layouts.app')

@section('title', 'Detail '.$order->code)

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">Pesanan <span class="ticket-code">{{ $order->code }}</span></h1>
        <span class="badge fs-6 text-bg-{{ $order->status->badge() }}">{{ $order->status->label() }}</span>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-body">
                    <p class="mb-1"><strong>{{ $order->user->name }}</strong> ({{ $order->user->email }}) {{ $order->user->phone }}</p>
                    <p class="text-muted">{{ $order->event->title }}</p>
                    <table class="table">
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

                    @foreach ($order->tickets as $ticket)
                        <div class="small">
                            <a class="ticket-code" href="{{ route('tickets.show', $ticket) }}">{{ $ticket->code }}</a>
                            — {{ $ticket->category->name }}
                            {{ $ticket->checked_in_at ? '(sudah check-in)' : '' }}
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-body">
                    <h2 class="h5">Verifikasi Pembayaran</h2>

                    @if ($order->payment_proof_path)
                        <p>
                            <a class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener" href="{{ route('orders.proof.show', $order) }}">Buka bukti transfer</a>
                            <span class="small text-muted d-block mt-1">Diunggah {{ $order->proof_uploaded_at?->translatedFormat('d M Y H:i') }}</span>
                        </p>
                    @else
                        <p class="text-muted">Belum ada bukti pembayaran.</p>
                    @endif

                    @if ($order->status === \App\Enums\OrderStatus::WaitingVerification)
                        <p class="small">Cocokkan dengan mutasi rekening sebelum menyetujui.</p>
                        <form method="POST" action="{{ route('admin.orders.approve', $order) }}" onsubmit="return confirm('Setujui pembayaran dan terbitkan tiket?')">
                            @csrf
                            <button class="btn btn-success w-100 mb-3">✔ Setujui & Terbitkan E-Ticket</button>
                        </form>
                        <form method="POST" action="{{ route('admin.orders.reject', $order) }}">
                            @csrf
                            <input name="reason" class="form-control mb-2" placeholder="Alasan penolakan" maxlength="200" required>
                            <button class="btn btn-outline-danger w-100">Tolak Bukti</button>
                        </form>
                    @elseif ($order->status === \App\Enums\OrderStatus::Paid)
                        <div class="alert alert-success mb-0">Lunas {{ $order->paid_at->translatedFormat('d M Y H:i') }}.</div>
                    @elseif ($order->admin_note)
                        <div class="alert alert-warning mb-0">Catatan: {{ $order->admin_note }}</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
