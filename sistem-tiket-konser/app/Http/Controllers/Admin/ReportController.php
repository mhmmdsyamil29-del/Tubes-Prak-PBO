<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function sales(Request $request)
    {
        $eventId = $request->integer('event_id');

        return response()->streamDownload(function () use ($eventId) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8

            $this->writeRow($out, ['Kode Pesanan', 'Tanggal Lunas', 'Event', 'Pembeli', 'Email', 'Kategori', 'Jumlah', 'Harga', 'Subtotal']);

            $orders = Order::query()
                ->with(['user', 'event', 'items.category'])
                ->where('status', OrderStatus::Paid->value)
                ->when($eventId, fn ($query) => $query->where('event_id', $eventId))
                ->lazyById(200);

            foreach ($orders as $order) {
                foreach ($order->items as $item) {
                    $this->writeRow($out, [
                        $order->code,
                        $order->paid_at?->format('Y-m-d H:i'),
                        $order->event->title,
                        $order->user->name,
                        $order->user->email,
                        $item->category->name,
                        $item->quantity,
                        $item->unit_price,
                        $item->subtotal,
                    ]);
                }
            }

            fclose($out);
        }, 'laporan-penjualan-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @param resource $out */
    private function writeRow($out, array $row): void
    {
        // Cegah CSV/formula injection saat file dibuka di Excel.
        $safe = array_map(
            fn ($value) => is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value,
            $row
        );

        fputcsv($out, $safe, ',', '"', '');
    }
}
