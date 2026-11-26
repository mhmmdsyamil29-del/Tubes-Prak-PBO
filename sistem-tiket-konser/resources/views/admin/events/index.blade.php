@extends('layouts.app')

@section('title', 'Kelola Event')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">Kelola Event</h1>
        <a href="{{ route('admin.events.create') }}" class="btn btn-primary">+ Event Baru</a>
    </div>
    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Judul</th><th>Jadwal</th><th>Kategori</th><th>Status</th><th></th></tr></thead>
                <tbody>
                @forelse ($events as $event)
                    <tr>
                        <td>
                            <a href="{{ route('events.show', $event) }}">{{ $event->title }}</a>
                            <div class="small text-muted">{{ $event->venue }}, {{ $event->city }}</div>
                        </td>
                        <td>{{ $event->starts_at->translatedFormat('d M Y H:i') }}</td>
                        <td>{{ $event->categories_count }}</td>
                        <td><span class="badge text-bg-{{ $event->status->badge() }}">{{ $event->status->label() }}</span></td>
                        <td class="text-end text-nowrap">
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.events.edit', $event) }}">Ubah</a>
                            <form class="d-inline" method="POST" action="{{ route('admin.events.destroy', $event) }}" onsubmit="return confirm('Hapus event ini?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">Hapus</button>
                            </form>
                        </td>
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
