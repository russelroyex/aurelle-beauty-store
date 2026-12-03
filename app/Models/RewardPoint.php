<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One change to a customer's Glow points: earned on an order, spent at checkout, a bonus,
 * an admin adjustment, points expired or given back. The balance is the sum of the rows.
 */
class RewardPoint extends Model
{
    public const TYPES = ['earned', 'spent', 'bonus', 'adjusted', 'expired', 'returned'];

    protected $fillable = ['user_id', 'order_id', 'admin_id', 'points', 'type', 'note', 'available_at'];

    protected $attributes = ['order_id' => null, 'admin_id' => null, 'note' => null, 'available_at' => null];

    protected function casts(): array
    {
        return ['points' => 'integer', 'available_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    /** Rows that count towards what can be spent now (earned points become usable later). */
    public function scopeUsable(Builder $query): Builder
    {
        return $query->where(fn ($q) => $q->whereNull('available_at')->orWhere('available_at', '<=', now()));
    }
}
