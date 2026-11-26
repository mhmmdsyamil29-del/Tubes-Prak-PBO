<?php

namespace App\Http\Controllers\Gate;

use App\Enums\EventStatus;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Services\CheckInService;
use Illuminate\Http\Request;

class CheckInController extends Controller
{
    public function index(Request $request)
    {
        $events = Event::query()
            ->where('status', EventStatus::Published->value)
            ->orderBy('starts_at')
            ->get();

        $selected = $events->firstWhere('id', $request->integer('event_id'));

        $summary = null;
        $recent = collect();

        if ($selected) {
            $summary = [
                'total' => $selected->tickets()->count(),
                'entered' => $selected->tickets()->whereNotNull('checked_in_at')->count(),
            ];

            $recent = $selected->tickets()
                ->with(['category', 'checker'])
                ->whereNotNull('checked_in_at')
                ->orderByDesc('checked_in_at')
                ->limit(10)
                ->get();
        }

        return view('gate.index', compact('events', 'selected', 'summary', 'recent'));
    }

    public function store(Request $request, CheckInService $checkIns)
    {
        $data = $request->validate([
            'event_id' => ['required', 'integer', 'exists:events,id'],
            'code' => ['required', 'string', 'max:60'],
        ]);

        $event = Event::findOrFail($data['event_id']);
        $result = $checkIns->checkIn($data['code'], $event, $request->user());

        return redirect()->route('gate.index', ['event_id' => $event->getKey()])->with('result', $result);
    }
}
