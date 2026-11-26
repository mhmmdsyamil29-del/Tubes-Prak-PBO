<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Services\OrderService;
use Illuminate\Http\Request;

class EventController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q'));

        $events = Event::query()
            ->upcoming()
            ->when($search !== '', fn ($query) => $query->where(fn ($inner) => $inner
                ->where('title', 'like', "%{$search}%")
                ->orWhere('artist', 'like', "%{$search}%")
                ->orWhere('city', 'like', "%{$search}%")))
            ->withMin('categories', 'price')
            ->orderBy('starts_at')
            ->paginate(9)
            ->withQueryString();

        return view('events.index', compact('events', 'search'));
    }

    public function show(Request $request, Event $event, OrderService $orders)
    {
        $visible = in_array($event->status, [EventStatus::Published, EventStatus::Finished], true);

        // Admin boleh melihat pratinjau event draft.
        abort_unless($visible || $request->user()?->isAdmin(), 404);

        $orders->expireOverdue();

        $event->load(['categories' => fn ($query) => $query->orderByDesc('price')]);

        return view('events.show', compact('event'));
    }
}
