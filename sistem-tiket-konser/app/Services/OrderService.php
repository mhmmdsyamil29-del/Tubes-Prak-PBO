<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\OrderStatus;
use App\Exceptions\TicketingException;
use App\Models\Event;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderService
{
    /**
     * Membuat pesanan sekaligus menahan kuota.
     *
     * @param  array<int|string, mixed>  $quantities  [ticket_category_id => jumlah]
     */
    public function create(User $user, Event $event, array $quantities): Order
    {
        $this->expireOverdue();

        $quantities = collect($quantities)
            ->map(fn ($qty) => (int) $qty)
            ->filter(fn (int $qty) => $qty > 0)
            ->sortKeys(); // urutan kunci yang konsisten mencegah deadlock

        if ($quantities->isEmpty()) {
            throw new TicketingException('Pilih minimal 1 tiket.');
        }

        return DB::transaction(function () use ($user, $event, $quantities) {
            // Mengunci baris user: dua request bersamaan tidak bisa melewati batas per akun.
            User::query()->whereKey($user->getKey())->lockForUpdate()->first();

            $event = Event::query()->findOrFail($event->getKey());

            if (! $event->isOnSale()) {
                throw new TicketingException('Penjualan tiket untuk event ini tidak tersedia.');
            }

            $alreadyOwned = (int) OrderItem::query()
                ->whereHas('order', fn ($query) => $query
                    ->where('user_id', $user->getKey())
                    ->where('event_id', $event->getKey())
                    ->whereIn('status', OrderStatus::activeValues()))
                ->sum('quantity');

            if ($alreadyOwned + $quantities->sum() > $event->max_per_user) {
                throw new TicketingException(
                    "Maksimal {$event->max_per_user} tiket per akun untuk event ini. Anda sudah memiliki/memesan {$alreadyOwned}."
                );
            }

            $categories = $event->categories()
                ->whereIn('id', $quantities->keys()->all())
                ->get()
                ->keyBy('id');

            $lines = [];

            foreach ($quantities as $categoryId => $qty) {
                $category = $categories->get($categoryId);

                if (! $category) {
                    throw new TicketingException('Kategori tiket tidak valid.');
                }

                if (! $category->isWithinSalesPeriod()) {
                    throw new TicketingException("Penjualan kategori {$category->name} belum dibuka atau sudah ditutup.");
                }

                // UPDATE bersyarat bersifat atomik, sehingga kuota tidak bisa oversold.
                $reserved = TicketCategory::query()
                    ->whereKey($category->getKey())
                    ->whereRaw('booked + ? <= quota', [$qty])
                    ->increment('booked', $qty);

                if ($reserved === 0) {
                    throw new TicketingException("Sisa tiket {$category->name} tidak mencukupi.");
                }

                // Baca harga setelah baris terkunci oleh UPDATE di atas.
                $price = (int) TicketCategory::query()->whereKey($category->getKey())->value('price');

                $lines[] = [
                    'ticket_category_id' => $category->getKey(),
                    'quantity' => $qty,
                    'unit_price' => $price,
                    'subtotal' => $price * $qty,
                ];
            }

            $order = Order::create([
                'code' => 'ORD-'.now()->format('ymd').'-'.Str::upper(Str::random(8)),
                'user_id' => $user->getKey(),
                'event_id' => $event->getKey(),
                'status' => OrderStatus::Pending,
                'total_amount' => array_sum(array_column($lines, 'subtotal')),
                'expires_at' => now()->addMinutes(config('ticketing.payment_window_minutes')),
            ]);

            $order->items()->createMany($lines);

            return $order;
        }, 3);
    }

    public function submitProof(Order $order, string $path): void
    {
        $this->expireIfOverdue($order);

        if ($order->event()->value('status') === EventStatus::Cancelled) {
            throw new TicketingException('Event sudah dibatalkan. Jangan lakukan pembayaran.');
        }

        $updated = Order::query()
            ->whereKey($order->getKey())
            ->where('status', OrderStatus::Pending->value)
            ->where('expires_at', '>', now())
            ->update([
                'status' => OrderStatus::WaitingVerification->value,
                'payment_proof_path' => $path,
                'proof_uploaded_at' => now(),
                'admin_note' => null,
            ]);

        if ($updated === 0) {
            throw new TicketingException('Pesanan ini sudah tidak bisa menerima bukti pembayaran.');
        }

        $order->refresh();
    }

    /** Verifikasi pembayaran lalu terbitkan e-ticket. */
    public function approve(Order $order, User $admin): void
    {
        DB::transaction(function () use ($order, $admin) {
            if ($order->event()->value('status') === EventStatus::Cancelled) {
                throw new TicketingException('Event sudah dibatalkan; pembayaran tidak dapat disetujui.');
            }

            $this->transition($order, OrderStatus::WaitingVerification, [
                'status' => OrderStatus::Paid->value,
                'paid_at' => now(),
                'verified_by' => $admin->getKey(),
                'admin_note' => null,
            ]);

            $order->load('items', 'user');

            foreach ($order->items as $item) {
                for ($i = 0; $i < $item->quantity; $i++) {
                    Ticket::create([
                        'code' => 'TKT-'.strtoupper(bin2hex(random_bytes(10))),
                        'order_id' => $order->getKey(),
                        'event_id' => $order->event_id,
                        'ticket_category_id' => $item->ticket_category_id,
                        'holder_name' => $order->user->name,
                    ]);
                }
            }
        }, 3);
    }

    /** Bukti ditolak: pembeli mendapat batas waktu baru untuk mengunggah ulang. */
    public function reject(Order $order, string $reason): void
    {
        $this->transition($order, OrderStatus::WaitingVerification, [
            'status' => OrderStatus::Pending->value,
            'admin_note' => $reason,
            'expires_at' => now()->addMinutes(config('ticketing.payment_window_minutes')),
        ]);
    }

    public function cancel(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $this->transition($order, OrderStatus::Pending, [
                'status' => OrderStatus::Cancelled->value,
            ]);

            $this->releaseStock($order);
        }, 3);
    }

    public function expireIfOverdue(Order $order): bool
    {
        $expired = DB::transaction(function () use ($order) {
            $updated = Order::query()
                ->whereKey($order->getKey())
                ->where('status', OrderStatus::Pending->value)
                ->where('expires_at', '<=', now())
                ->update(['status' => OrderStatus::Expired->value]);

            if ($updated === 0) {
                return false;
            }

            $this->releaseStock($order);

            return true;
        }, 3);

        if ($expired) {
            $order->refresh();
        }

        return $expired;
    }

    public function expireOverdue(): int
    {
        return Order::query()
            ->where('status', OrderStatus::Pending->value)
            ->where('expires_at', '<=', now())
            ->get()
            ->filter(fn (Order $order) => $this->expireIfOverdue($order))
            ->count();
    }

    /** Pindah status hanya jika status saat ini masih sesuai (mencegah proses ganda). */
    private function transition(Order $order, OrderStatus $from, array $attributes): void
    {
        $updated = Order::query()
            ->whereKey($order->getKey())
            ->where('status', $from->value)
            ->update($attributes);

        if ($updated === 0) {
            throw new TicketingException('Status pesanan sudah berubah. Silakan muat ulang halaman.');
        }

        $order->refresh();
    }

    private function releaseStock(Order $order): void
    {
        foreach ($order->items()->orderBy('ticket_category_id')->get() as $item) {
            TicketCategory::query()
                ->whereKey($item->ticket_category_id)
                ->decrement('booked', $item->quantity);
        }
    }
}
