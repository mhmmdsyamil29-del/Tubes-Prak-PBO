@extends('layouts.app')

@section('title', 'Gate Check-in')

@section('content')
    <h1 class="h4 mb-3">Gate Check-in</h1>

    <form method="GET" action="{{ route('gate.index') }}" class="mb-3">
        <select name="event_id" class="form-select" onchange="this.form.submit()" aria-label="Pilih event">
            <option value="">— Pilih event —</option>
            @foreach ($events as $event)
                <option value="{{ $event->id }}" @selected($selected?->id === $event->id)>
                    {{ $event->title }} ({{ $event->starts_at->translatedFormat('d M Y') }})
                </option>
            @endforeach
        </select>
    </form>

    @if ($selected)
        @if (session('result'))
            @php
                $result = session('result');
            @endphp
            <div class="alert alert-{{ $result['ok'] ? 'success' : 'danger' }} text-center">
                <div class="fs-3 fw-bold">{{ $result['ok'] ? '✅' : '⛔' }} {{ $result['message'] }}</div>
                @if ($result['ticket'])
                    <div class="fs-5">{{ $result['ticket']['holder'] }} · {{ $result['ticket']['category'] }}</div>
                    <div class="ticket-code">{{ $result['ticket']['code'] }}</div>
                @endif
            </div>
        @endif

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-body">
                        <p class="fs-5">Sudah masuk: <strong>{{ $summary['entered'] }}</strong> / {{ $summary['total'] }}</p>
                        <form id="checkin-form" method="POST" action="{{ route('gate.check-in') }}">
                            @csrf
                            <input type="hidden" name="event_id" value="{{ $selected->id }}">
                            <div class="input-group mb-3">
                                <input id="code" name="code" class="form-control form-control-lg ticket-code" placeholder="TKT-..." autocomplete="off" required autofocus>
                                <button class="btn btn-primary">Check-in</button>
                            </div>
                        </form>
                        <button type="button" id="camera-btn" class="btn btn-outline-secondary w-100">📷 Scan dengan Kamera</button>
                        <div id="reader" class="mt-3"></div>
                        <p class="small text-muted mt-2 mb-0">Scanner USB bisa langsung dipakai di kolom di atas. Kamera hanya aktif lewat HTTPS atau localhost.</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-body">
                        <h2 class="h6">10 check-in terakhir</h2>
                        @forelse ($recent as $ticket)
                            <div class="border-bottom py-2 small">
                                <strong>{{ $ticket->holder_name }}</strong> · {{ $ticket->category->name }}
                                <div class="text-muted">{{ $ticket->checked_in_at->translatedFormat('d M H:i:s') }} oleh {{ $ticket->checker?->name }}</div>
                            </div>
                        @empty
                            <p class="text-muted small mb-0">Belum ada.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    @else
        <p class="text-muted">Pilih event untuk mulai memindai tiket.</p>
    @endif
@endsection

@push('scripts')
    @if ($selected)
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js"></script>
    <script>
        let scanner = null;

        function startCamera() {
            if (scanner) return;
            let submitted = false;
            scanner = new Html5Qrcode('reader');
            scanner.start({ facingMode: 'environment' }, { fps: 10, qrbox: 220 }, (text) => {
                if (submitted) return;
                submitted = true;
                document.getElementById('code').value = text;
                document.getElementById('checkin-form').submit();
            }).then(() => {
                try { sessionStorage.setItem('gateCamera', '1'); } catch (e) {}
            }).catch((error) => {
                scanner = null;
                alert('Kamera tidak bisa dibuka: ' + error);
            });
        }

        document.getElementById('camera-btn').addEventListener('click', startCamera);

        // Nyalakan lagi otomatis setelah halaman memuat hasil scan sebelumnya.
        try { if (sessionStorage.getItem('gateCamera') === '1') startCamera(); } catch (e) {}
    </script>
    @endif
@endpush
