@extends('layouts.app')

@section('title', 'Pesanan Saya')

@section('content')
    <h1 class="h4 mb-3">Pesanan Saya</h1>
    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Kode</th><th>Event</th><th>Total</th><th>Status</th><th></th></tr></thead>
                <tbody>
                @forelse ($orders as $order)
                    <tr>
                        <td class="ticket-code">{{ $order->code }}</td>
                        <td>{{ $order->event->title }}</td>
                        <td>@rupiah($order->total_amount)</td>
                        <td><span class="badge text-bg-{{ $order->status->badge() }}">{{ $order->status->label() }}</span></td>
                        <td class="text-end"><a href="{{ route('orders.show', $order) }}" class="btn btn-sm btn-outline-primary">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">Belum ada pesanan.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $orders->links() }}</div>
@endsection
