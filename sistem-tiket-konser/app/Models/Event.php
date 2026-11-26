<?php

namespace App\Models;

use App\Enums\EventStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    protected $fillable = [
        'title', 'slug', 'artist', 'description', 'venue', 'city',
        'starts_at', 'poster_path', 'status', 'max_per_user',
    ];

    protected $attributes = ['status' => 'draft', 'max_per_user' => 4];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'status' => EventStatus::class,
            'max_per_user' => 'integer',
        ];
    }

    public function categories(): HasMany
    {
        return $this->hasMany(TicketCategory::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function scopeUpcoming(Builder $query): void
    {
        $query->where('status', EventStatus::Published->value)
            ->where('starts_at', '>', now());
    }

    public function isOnSale(): bool
    {
        return $this->status === EventStatus::Published && $this->starts_at->isFuture();
    }

    public function posterUrl(): ?string
    {
        return $this->poster_path ? asset('storage/'.$this->poster_path) : null;
    }
}
