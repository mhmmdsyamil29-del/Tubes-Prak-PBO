<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Order;
use App\Models\Ticket;
use App\Services\OrderService;

class DashboardController extends Controller
{
    public function index(OrderService $orders)
    {
        $orders->expireOverdue();

        $stats = [
            'revenue' => (int) Order::where('status', OrderStatus::Paid->value)->sum('total_amount'),
            'tickets' => Ticket::count(),
            'waiting' => Order::where('status', OrderStatus::WaitingVerification->value)->count(),
            'upcoming' => Event::query()->upcoming()->count(),
        ];

        $events = Event::query()
            ->withSum('categories as quota_total', 'quota')
            ->withCount([
                'tickets as sold_count',
                'tickets as checked_in_count' => fn ($query) => $query->whereNotNull('checked_in_at'),
            ])
            ->withSum([
                'orders as revenue' => fn ($query) => $query->where('status', OrderStatus::Paid->value),
            ], 'total_amount')
            ->orderByDesc('starts_at')
            ->paginate(10);

        return view('admin.dashboard', compact('stats', 'events'));
    }
}
