<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

class Banner extends Model
{
    use Auditable, HasTranslations;

    public const PLACEMENTS = ['hero', 'promo', 'mega'];

    public array $translatable = ['title', 'text', 'button_label', 'eyebrow'];

    protected $fillable = ['placement', 'title', 'eyebrow', 'text', 'button_label', 'url', 'image_id', 'starts_at', 'ends_at', 'is_active', 'sort_order'];

    protected $attributes = [
        'eyebrow' => null,
        'text' => null,
        'button_label' => null,
        'url' => null,
        'image_id' => null,
        'starts_at' => null,
        'ends_at' => null,
        'is_active' => true,
        'sort_order' => 0,
    ];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    public function image(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'image_id');
    }

    /** Active and inside its start/end dates. */
    public function scopeLive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->orderBy('sort_order')->orderByDesc('id');
    }

    /** Relative links ("/collections/sale") open in the visitor's language. */
    public function href(): ?string
    {
        if (! $this->url) {
            return null;
        }

        return str_starts_with($this->url, '/') ? store_url($this->url) : $this->url;
    }
}
