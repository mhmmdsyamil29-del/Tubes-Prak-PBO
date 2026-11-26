<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    public function show(Request $request, Ticket $ticket)
    {
        $ticket->load(['order', 'event', 'category']);

        abort_unless($ticket->order->isOwnedBy($request->user()) || $request->user()->isAdmin(), 403);

        return view('tickets.show', compact('ticket'));
    }
}
