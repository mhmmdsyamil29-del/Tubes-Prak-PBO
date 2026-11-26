@extends('layouts.app')

@section('title', $event->exists ? 'Ubah Event' : 'Event Baru')

@section('content')
    <h1 class="h4 mb-3">{{ $event->exists ? 'Ubah Event' : 'Event Baru' }}</h1>

    <div class="card mb-4">
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data"
                  action="{{ $event->exists ? route('admin.events.update', $event) : route('admin.events.store') }}">
                @csrf
                @if ($event->exists)
                    @method('PUT')
                @endif
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="title">Judul event</label>
                        <input id="title" name="title" class="form-control" value="{{ old('title', $event->title) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="artist">Artis / Band</label>
                        <input id="artist" name="artist" class="form-control" value="{{ old('artist', $event->artist) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="venue">Venue</label>
                        <input id="venue" name="venue" class="form-control" value="{{ old('venue', $event->venue) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="city">Kota</label>
                        <input id="city" name="city" class="form-control" value="{{ old('city', $event->city) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="starts_at">Waktu mulai</label>
                        <input id="starts_at" type="datetime-local" name="starts_at" class="form-control"
                               value="{{ old('starts_at', $event->starts_at?->format('Y-m-d\TH:i')) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="status">Status</label>
                        <select id="status" name="status" class="form-select">
                            @foreach (\App\Enums\EventStatus::cases() as $status)
                                <option value="{{ $status->value }}" @selected(old('status', $event->status->value) === $status->value)>{{ $status->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="max_per_user">Maks. tiket per akun</label>
                        <input id="max_per_user" type="number" min="1" max="10" name="max_per_user" class="form-control"
                               value="{{ old('max_per_user', $event->max_per_user) }}" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="description">Deskripsi</label>
                        <textarea id="description" name="description" rows="4" class="form-control">{{ old('description', $event->description) }}</textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="poster">Poster (JPG/PNG/WEBP, maks. 2 MB)</label>
                        <input id="poster" type="file" name="poster" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                        @if ($event->posterUrl())
                            <img src="{{ $event->posterUrl() }}" alt="Poster saat ini" class="mt-2 rounded" style="max-height: 120px">
                        @endif
                    </div>
                </div>
                <button class="btn btn-primary mt-3">Simpan</button>
                <a href="{{ route('admin.events.index') }}" class="btn btn-link mt-3">Kembali</a>
            </form>
        </div>
    </div>

    @if ($event->exists)
        <div class="card">
            <div class="card-body">
                <h2 class="h5">Kategori Tiket</h2>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead><tr><th>Nama</th><th>Harga (Rp)</th><th>Kuota</th><th>Dipesan</th><th>Jual dari</th><th>Jual sampai</th><th></th></tr></thead>
                        <tbody>
                        @foreach ($event->categories as $category)
                            <tr>
                                <td><input form="cat-{{ $category->id }}" name="name" class="form-control" style="min-width: 110px" value="{{ $category->name }}" required></td>
                                <td><input form="cat-{{ $category->id }}" name="price" type="number" min="1000" class="form-control" style="min-width: 120px" value="{{ $category->price }}" required></td>
                                <td><input form="cat-{{ $category->id }}" name="quota" type="number" min="{{ $category->booked }}" class="form-control" style="min-width: 90px" value="{{ $category->quota }}" required></td>
                                <td>{{ $category->booked }}</td>
                                <td><input form="cat-{{ $category->id }}" name="sales_start_at" type="datetime-local" class="form-control" value="{{ $category->sales_start_at?->format('Y-m-d\TH:i') }}"></td>
                                <td><input form="cat-{{ $category->id }}" name="sales_end_at" type="datetime-local" class="form-control" value="{{ $category->sales_end_at?->format('Y-m-d\TH:i') }}"></td>
                                <td class="text-nowrap">
                                    <form id="cat-{{ $category->id }}" class="d-inline" method="POST" action="{{ route('admin.categories.update', $category) }}">
                                        @csrf
                                        @method('PUT')
                                        <button class="btn btn-sm btn-outline-primary">Simpan</button>
                                    </form>
                                    <form class="d-inline" method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Hapus kategori ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>

                <h3 class="h6 mt-3">Tambah kategori</h3>
                <form method="POST" action="{{ route('admin.categories.store', $event) }}" class="row g-2">
                    @csrf
                    <div class="col-md-3"><input name="name" class="form-control" placeholder="Nama (mis. VIP)" value="{{ old('name') }}" required></div>
                    <div class="col-md-2"><input name="price" type="number" min="1000" class="form-control" placeholder="Harga" value="{{ old('price') }}" required></div>
                    <div class="col-md-2"><input name="quota" type="number" min="0" class="form-control" placeholder="Kuota" value="{{ old('quota') }}" required></div>
                    <div class="col-md-2"><input name="sales_start_at" type="datetime-local" class="form-control" aria-label="Jual dari" value="{{ old('sales_start_at') }}"></div>
                    <div class="col-md-2"><input name="sales_end_at" type="datetime-local" class="form-control" aria-label="Jual sampai" value="{{ old('sales_end_at') }}"></div>
                    <div class="col-md-1"><button class="btn btn-primary w-100">+</button></div>
                </form>
            </div>
        </div>
    @endif
@endsection
