@extends('layouts.app')

@section('title', 'Dashboard Admin')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">Dashboard</h1>
        <a href="{{ route('admin.reports.sales') }}" class="btn btn-outline-primary btn-sm">⬇ Unduh Semua Penjualan (CSV)</a>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3"><div class="card"><div class="card-body">
            <div class="small text-muted">Pendapatan (lunas)</div><div class="h5 mb-0">@rupiah($stats['revenue'])</div>
        </div></div></div>
        <div class="col-6 col-lg-3"><div class="card"><div class="card-body">
            <div class="small text-muted">Tiket terjual</div><div class="h5 mb-0">{{ number_format($stats['tickets'], 0, ',', '.') }}</div>
        </div></div></div>
        <div class="col-6 col-lg-3"><div class="card"><div class="card-body">
            <div class="small text-muted">Perlu diverifikasi</div>
            <a class="h5 mb-0 d-block" href="{{ route('admin.orders.index', ['status' => 'waiting_verification']) }}">{{ $stats['waiting'] }} pesanan</a>
        </div></div></div>
        <div class="col-6 col-lg-3"><div class="card"><div class="card-body">
            <div class="small text-muted">Event mendatang</div><div class="h5 mb-0">{{ $stats['upcoming'] }}</div>
        </div></div></div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Event</th><th>Terjual / Kuota</th><th>Check-in</th><th>Pendapatan</th><th></th></tr></thead>
                <tbody>
                @forelse ($events as $event)
                    @php
                        $percent = $event->quota_total > 0 ? round($event->sold_count / $event->quota_total * 100) : 0;
                    @endphp
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $event->title }}</div>
                            <div class="small text-muted">{{ $event->starts_at->translatedFormat('d M Y') }} · {{ $event->status->label() }}</div>
                        </td>
                        <td style="min-width: 160px">
                            {{ $event->sold_count }} / {{ (int) $event->quota_total }}
                            <div class="progress" style="height: 6px"><div class="progress-bar" style="width: {{ $percent }}%"></div></div>
                        </td>
                        <td>{{ $event->checked_in_count }}</td>
                        <td>@rupiah($event->revenue)</td>
                        <td class="text-end"><a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.reports.sales', ['event_id' => $event->id]) }}">CSV</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">Belum ada event.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $events->links() }}</div>
@endsection
