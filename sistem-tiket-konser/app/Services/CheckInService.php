<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\OrderStatus;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\User;

class CheckInService
{
    /**
     * @return array{ok: bool, status: string, message: string, ticket: ?array<string, string>}
     */
    public function checkIn(string $code, Event $event, User $staff): array
    {
        $ticket = Ticket::query()
            ->with(['order', 'category'])
            ->where('code', strtoupper(trim($code)))
            ->first();

        if (! $ticket) {
            return $this->result('invalid', 'Tiket tidak ditemukan.');
        }

        if ($ticket->event_id !== (int) $event->getKey()) {
            return $this->result('wrong_event', 'Tiket ini untuk event lain.', $ticket);
        }

        if ($event->status === EventStatus::Cancelled) {
            return $this->result('cancelled', 'Event sudah dibatalkan.', $ticket);
        }

        if ($ticket->order->status !== OrderStatus::Paid) {
            return $this->result('unpaid', 'Pesanan tiket ini belum lunas.', $ticket);
        }

        // Hanya satu request yang bisa mengisi checked_in_at (anti tiket ganda).
        $updated = Ticket::query()
            ->whereKey($ticket->getKey())
            ->whereNull('checked_in_at')
            ->update([
                'checked_in_at' => now(),
                'checked_in_by' => $staff->getKey(),
            ]);

        if ($updated === 0) {
            $ticket->refresh();

            return $this->result(
                'already_used',
                'DITOLAK: tiket sudah dipakai pada '.$ticket->checked_in_at->translatedFormat('d M Y H:i:s').'.',
                $ticket
            );
        }

        return $this->result('success', 'VALID: silakan masuk.', $ticket);
    }

    private function result(string $status, string $message, ?Ticket $ticket = null): array
    {
        return [
            'ok' => $status === 'success',
            'status' => $status,
            'message' => $message,
            'ticket' => $ticket ? [
                'code' => $ticket->code,
                'holder' => $ticket->holder_name,
                'category' => $ticket->category->name,
            ] : null,
        ];
    }
}
