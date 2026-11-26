<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EventStatus;
use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EventController extends Controller
{
    public function index()
    {
        $events = Event::query()->withCount('categories')->orderByDesc('starts_at')->paginate(15);

        return view('admin.events.index', compact('events'));
    }

    public function create()
    {
        return view('admin.events.form', ['event' => new Event]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = Str::slug($data['title']).'-'.Str::lower(Str::random(5));

        if ($request->hasFile('poster')) {
            $data['poster_path'] = $request->file('poster')->store('posters', 'public');
        }

        $event = Event::create($data);

        return redirect()->route('admin.events.edit', $event)
            ->with('success', 'Event dibuat. Sekarang tambahkan kategori tiket.');
    }

    public function edit(Event $event)
    {
        $event->load(['categories' => fn ($query) => $query->orderByDesc('price')]);

        return view('admin.events.form', compact('event'));
    }

    public function update(Request $request, Event $event)
    {
        $data = $this->validated($request);
        $oldPoster = null;

        if ($request->hasFile('poster')) {
            $oldPoster = $event->poster_path;
            $data['poster_path'] = $request->file('poster')->store('posters', 'public');
        }

        $event->update($data);

        if ($oldPoster) {
            Storage::disk('public')->delete($oldPoster);
        }

        return redirect()->route('admin.events.edit', $event)->with('success', 'Event diperbarui.');
    }

    public function destroy(Event $event)
    {
        if ($event->orders()->exists()) {
            return back()->with('error', 'Event yang sudah memiliki pesanan tidak bisa dihapus. Ubah statusnya menjadi Dibatalkan.');
        }

        $poster = $event->poster_path;
        $event->delete();

        if ($poster) {
            Storage::disk('public')->delete($poster);
        }

        return redirect()->route('admin.events.index')->with('success', 'Event dihapus.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'artist' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'venue' => ['required', 'string', 'max:150'],
            'city' => ['required', 'string', 'max:80'],
            'starts_at' => ['required', 'date'],
            'status' => ['required', Rule::enum(EventStatus::class)],
            'max_per_user' => ['required', 'integer', 'min:1', 'max:10'],
            'poster' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        unset($data['poster']);

        return $data;
    }
}
