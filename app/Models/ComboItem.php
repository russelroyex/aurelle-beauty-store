<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One product in a combo package, and how many of it. */
class ComboItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['combo_id', 'product_id', 'quantity', 'sort_order'];

    protected $attributes = ['quantity' => 1, 'sort_order' => 0];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'sort_order' => 'integer'];
    }

    public function combo(): BelongsTo
    {
        return $this->belongsTo(Combo::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
