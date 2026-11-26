<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(private OrderService $orders) {}

    public function index(Request $request)
    {
        $this->orders->expireOverdue();

        $status = OrderStatus::tryFrom((string) $request->query('status'));
        $search = trim((string) $request->query('q'));

        $orders = Order::query()
            ->with(['user', 'event'])
            ->when($status, fn ($query) => $query->where('status', $status->value))
            ->when($search !== '', fn ($query) => $query->where(fn ($inner) => $inner
                ->where('code', 'like', "%{$search}%")
                ->orWhereHas('user', fn ($user) => $user->where('email', 'like', "%{$search}%"))))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.orders.index', compact('orders', 'status', 'search'));
    }

    public function show(Order $order)
    {
        $this->orders->expireIfOverdue($order);
        $order->load(['user', 'event', 'items.category', 'tickets.category']);

        return view('admin.orders.show', compact('order'));
    }

    public function approve(Request $request, Order $order)
    {
        $this->orders->approve($order, $request->user());

        return redirect()->route('admin.orders.show', $order)->with('success', 'Pembayaran disetujui, e-ticket terbit.');
    }

    public function reject(Request $request, Order $order)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:200']]);

        $this->orders->reject($order, $data['reason']);

        return redirect()->route('admin.orders.show', $order)->with('success', 'Bukti ditolak. Pembeli diminta mengunggah ulang.');
    }
}
