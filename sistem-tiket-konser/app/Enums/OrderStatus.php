<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case WaitingVerification = 'waiting_verification';
    case Paid = 'paid';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Pembayaran',
            self::WaitingVerification => 'Menunggu Verifikasi',
            self::Paid => 'Lunas',
            self::Cancelled => 'Dibatalkan',
            self::Expired => 'Kedaluwarsa',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::WaitingVerification => 'info',
            self::Paid => 'success',
            self::Cancelled => 'danger',
            self::Expired => 'secondary',
        };
    }

    /** Status yang masih memakai kuota tiket. */
    public static function activeValues(): array
    {
        return [self::Pending->value, self::WaitingVerification->value, self::Paid->value];
    }
}
