<?php

namespace App\Models;

use App\Models\Concerns\HasRichText;
use App\Models\Concerns\Auditable;
use App\Enums\ProductStatus;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class Product extends Model
{
    use Auditable, HasRichText, HasTranslations, SoftDeletes;

    public array $translatable = ['name', 'short_description', 'description', 'dimensions', 'delivery_returns', 'trust_badges', 'label_text', 'seo_title', 'seo_description', 'size', 'product_type', 'key_ingredients', 'benefits', 'how_to_use'];

    /** The labels a product can show (several at once); "custom" uses label_text. */
    public const LABELS = ['new', 'sale', 'hot', 'best_seller', 'limited', 'custom'];

    /** "Suitable for": the skin types a product can suit (beauty themes). */
    public const SKIN_TYPES = ['dry', 'oily', 'combination', 'normal', 'sensitive'];

    /** Written in the admin's HTML editor; cleaned on save (HasRichText). */
    protected array $richText = ['short_description', 'description', 'dimensions', 'delivery_returns', 'key_ingredients', 'benefits', 'how_to_use'];

    protected $fillable = [
        'name', 'slug', 'short_description', 'description', 'dimensions', 'delivery_returns', 'trust_badges', 'specifications', 'labels', 'label_text', 'status', 'is_featured', 'made_to_order', 'from_price', 'configuration', 'brand_id',
        'brand', 'seo_title', 'seo_description', 'published_at', 'size', 'product_type', 'skin_types', 'key_ingredients', 'benefits', 'how_to_use',
    ];

    protected $attributes = [
        'short_description' => null,
        'description' => null,
        'dimensions' => null,
        'delivery_returns' => null,
        'trust_badges' => null,
        'specifications' => null,
        'labels' => null,
        'label_text' => null,
        'status' => 'draft',
        'is_featured' => false,
        'made_to_order' => false,
        'from_price' => false,
        'configuration' => null,
        'brand_id' => null,
        'brand' => null,
        'seo_title' => null,
        'seo_description' => null,
        'published_at' => null,
        'size' => null,
        'product_type' => null,
        'skin_types' => null,
        'key_ingredients' => null,
        'benefits' => null,
        'how_to_use' => null,
        'rating_average' => null,
        'rating_count' => 0,
    ];

    /**
     * The specifications in one language: [['label' => …, 'value' => …, 'key' => bool], …].
     * "key" rows are the short list beside the price; all rows fill the Specifications tab.
     */
    public function specs(?string $locale = null): array
    {
        $locale ??= app()->getLocale();

        return collect((array) $this->specifications)->map(function ($row) use ($locale) {
            $pick = fn ($v) => is_array($v) ? (($v[$locale] ?? '') !== '' ? $v[$locale] : ($v['en'] ?? '')) : (string) $v;

            return ['label' => trim((string) $pick($row['label'] ?? '')), 'value' => trim((string) $pick($row['value'] ?? '')), 'key' => (bool) ($row['key'] ?? false)];
        })->filter(fn ($row) => $row['label'] !== '' || $row['value'] !== '')->values()->all();
    }

    /**
     * The labels to show, in the order they are listed: [['key' => 'hot', 'text' => 'HOT'], …].
     * "custom" shows the product's own wording (label_text), if it has some.
     */
    public function labelList(?string $locale = null): array
    {
        $locale ??= app()->getLocale();

        return collect((array) $this->labels)->filter(fn ($key) => in_array($key, self::LABELS, true))->unique()->map(function ($key) use ($locale) {
            $text = $key === 'custom'
                ? trim((string) $this->getTranslation('label_text', $locale, true))
                : __('store.labels.'.$key, [], $locale);

            return $text !== '' ? ['key' => $key, 'text' => $text] : null;
        })->filter()->values()->all();
    }

    protected function casts(): array
    {
        return [
            'status' => ProductStatus::class,
            'is_featured' => 'boolean',
            'made_to_order' => 'boolean',
            'from_price' => 'boolean',
            'configuration' => 'array',
            'specifications' => 'array',
            'labels' => 'array',
            'skin_types' => 'array',
            'published_at' => 'datetime',
            'rating_count' => 'integer',
            'rating_average' => 'decimal:2',
        ];
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('position')->orderBy('id');
    }

    public function options(): HasMany
    {
        return $this->hasMany(ProductOption::class)->orderBy('position');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class)->withPivot('position');
    }

    /** Skin and hair concerns this product answers (Products → Concerns). */
    public function concerns(): BelongsToMany
    {
        return $this->belongsToMany(Concern::class);
    }

    public function media(): BelongsToMany
    {
        return $this->belongsToMany(Media::class)->withPivot('position')->orderByPivot('position');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', ProductStatus::Active);
    }

    public function hasOptions(): bool
    {
        return $this->options->isNotEmpty();
    }

    /** First image, or null. Needs ->media loaded. */
    public function featuredImage(): ?Media
    {
        return $this->media->first();
    }

    /** [lowest, highest] price across active variants. Needs ->variants loaded. */
    public function priceRange(): array
    {
        $prices = $this->variants->where('is_active', true)->map(fn (ProductVariant $v) => $v->price->minor);

        if ($prices->isEmpty()) {
            return [null, null];
        }

        $currency = config('store.base_currency');

        return [Money::ofMinor($prices->min(), $currency), Money::ofMinor($prices->max(), $currency)];
    }

    /** Units in stock across variants that track stock, or null if none track it. */
    public function totalStock(): ?int
    {
        $tracked = $this->variants->where('track_inventory', true);

        return $tracked->isEmpty() ? null : (int) $tracked->sum('stock_quantity');
    }

    public function reviews(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ProductReview::class)->latest('id');
    }

    public function brandRecord(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }
}
