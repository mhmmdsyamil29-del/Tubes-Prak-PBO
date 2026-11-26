<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TicketCategory extends Model
{
    // "booked" hanya boleh diubah oleh OrderService.
    protected $fillable = ['event_id', 'name', 'price', 'quota', 'sales_start_at', 'sales_end_at'];

    protected $attributes = ['booked' => 0];

    protected function casts(): array
    {
        return [
            'event_id' => 'integer',
            'price' => 'integer',
            'quota' => 'integer',
            'booked' => 'integer',
            'sales_start_at' => 'datetime',
            'sales_end_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function available(): int
    {
        return max(0, $this->quota - $this->booked);
    }

    public function isWithinSalesPeriod(): bool
    {
        if ($this->sales_start_at && $this->sales_start_at->isFuture()) {
            return false;
        }

        return ! ($this->sales_end_at && $this->sales_end_at->isPast());
    }
}
