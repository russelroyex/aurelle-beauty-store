<?php

namespace App\Models;

use App\Casts\MoneyCast;
use App\Models\Concerns\Auditable;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

/**
 * A combo package (Products → Combo packages): products sold together at one price. The bag
 * gives the saving (App\Services\Promotions\ComboDeals) while the whole set is in it.
 */
class Combo extends Model
{
    use Auditable, HasTranslations;

    public array $translatable = ['name', 'tagline', 'description'];

    protected $fillable = ['name', 'slug', 'tagline', 'description', 'price', 'category_id', 'image_id', 'is_active', 'starts_at', 'ends_at', 'sort_order'];

    protected $attributes = ['tagline' => null, 'description' => null, 'category_id' => null, 'image_id' => null, 'is_active' => true, 'starts_at' => null, 'ends_at' => null, 'sort_order' => 0];

    protected function casts(): array
    {
        return ['price' => MoneyCast::class, 'is_active' => 'boolean', 'starts_at' => 'datetime', 'ends_at' => 'datetime', 'sort_order' => 'integer'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(ComboItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function image(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'image_id');
    }

    /** Active, inside its dates, ordered for the shop. */
    public function scopeLive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->orderBy('sort_order')->orderBy('id');
    }

    /**
     * What the products cost bought one by one (each product's lowest active price).
     * Needs items.product.variants loaded.
     */
    public function separatePrice(): Money
    {
        $total = Money::zero(config('store.base_currency'));
        foreach ($this->items as $item) {
            $variant = $item->product?->variants->where('is_active', true)->sortBy(fn ($v) => $v->price->minor)->first();
            if ($variant) {
                $total = $total->add($variant->price->multiply($item->quantity));
            }
        }

        return $total;
    }

    /** The saving against buying separately, never below zero. */
    public function savingAmount(): Money
    {
        $separate = $this->separatePrice();

        return $separate->isGreaterThan($this->price) ? $separate->subtract($this->price) : Money::zero($separate->currency);
    }

    /** Saving as a whole percentage of the separate price (for "Save 25%"). */
    public function savingPercent(): int
    {
        $separate = $this->separatePrice();

        return $separate->minor > 0 ? (int) round($this->savingAmount()->minor / $separate->minor * 100) : 0;
    }

    /** True when every product in it can be bought now. Needs items.product.variants loaded. */
    public function isAvailable(): bool
    {
        return $this->items->isNotEmpty() && $this->items->every(fn (ComboItem $i) => $i->product
            && $i->product->status === \App\Enums\ProductStatus::Active
            && $i->product->variants->contains(fn ($v) => $v->isPurchasable() && ($v->availableQuantity() === null || $v->availableQuantity() >= $i->quantity)));
    }
}
