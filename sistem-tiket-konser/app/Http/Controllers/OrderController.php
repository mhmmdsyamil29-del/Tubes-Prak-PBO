<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Throwable;

class OrderController extends Controller
{
    public function __construct(private OrderService $orders) {}

    public function index(Request $request)
    {
        $this->orders->expireOverdue();

        $orders = $request->user()->orders()
            ->with('event')
            ->latest('id')
            ->paginate(10);

        return view('orders.index', compact('orders'));
    }

    public function store(Request $request, Event $event)
    {
        $data = $request->validate([
            'quantities' => ['required', 'array'],
            'quantities.*' => ['nullable', 'integer', 'min:0', 'max:10'],
        ]);

        $order = $this->orders->create($request->user(), $event, $data['quantities']);

        return redirect()->route('orders.show', $order)
            ->with('success', 'Pesanan dibuat. Segera lakukan pembayaran sebelum batas waktu.');
    }

    public function show(Request $request, Order $order)
    {
        abort_unless($order->isOwnedBy($request->user()), 403);

        $this->orders->expireIfOverdue($order);
        $order->load(['event', 'items.category', 'tickets.category']);

        return view('orders.show', compact('order'));
    }

    public function cancel(Request $request, Order $order)
    {
        abort_unless($order->isOwnedBy($request->user()), 403);

        $this->orders->cancel($order);

        return redirect()->route('orders.show', $order)->with('success', 'Pesanan dibatalkan.');
    }

    public function uploadProof(Request $request, Order $order)
    {
        abort_unless($order->isOwnedBy($request->user()), 403);

        $request->validate([
            'payment_proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ]);

        $oldPath = $order->payment_proof_path;

        // Disk "local" bersifat privat: bukti tidak bisa diakses lewat URL publik.
        $path = $request->file('payment_proof')->store('payment-proofs', 'local');

        try {
            $this->orders->submitProof($order, $path);
        } catch (Throwable $e) {
            Storage::disk('local')->delete($path);

            throw $e;
        }

        if ($oldPath) {
            Storage::disk('local')->delete($oldPath);
        }

        return redirect()->route('orders.show', $order)
            ->with('success', 'Bukti pembayaran terkirim. Menunggu verifikasi admin.');
    }

    public function showProof(Request $request, Order $order)
    {
        abort_unless($order->isOwnedBy($request->user()) || $request->user()->isAdmin(), 403);
        abort_unless($order->payment_proof_path && Storage::disk('local')->exists($order->payment_proof_path), 404);

        return Storage::disk('local')->response($order->payment_proof_path, null, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
