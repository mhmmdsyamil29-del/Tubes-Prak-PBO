@extends('layouts.app')

@section('title', 'Kelola Pesanan')

@section('content')
    <h1 class="h4 mb-3">Kelola Pesanan</h1>

    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-4"><input name="q" value="{{ $search }}" class="form-control" placeholder="Kode pesanan / email"></div>
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">Semua status</option>
                @foreach (\App\Enums\OrderStatus::cases() as $option)
                    <option value="{{ $option->value }}" @selected($status === $option)>{{ $option->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-auto"><button class="btn btn-primary">Filter</button></div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Kode</th><th>Pembeli</th><th>Event</th><th>Total</th><th>Status</th><th></th></tr></thead>
                <tbody>
                @forelse ($orders as $order)
                    <tr>
                        <td class="ticket-code">{{ $order->code }}</td>
                        <td>{{ $order->user->name }}<div class="small text-muted">{{ $order->user->email }}</div></td>
                        <td>{{ $order->event->title }}</td>
                        <td>@rupiah($order->total_amount)</td>
                        <td><span class="badge text-bg-{{ $order->status->badge() }}">{{ $order->status->label() }}</span></td>
                        <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.orders.show', $order) }}">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada pesanan.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $orders->links() }}</div>
@endsection
