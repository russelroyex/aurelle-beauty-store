<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Translatable\HasTranslations;

/** A skin or hair concern (Products → Concerns): "Shop by concern", the Shop filter, mega menus. */
class Concern extends Model
{
    use Auditable, HasTranslations;

    /** The design's line icons a concern can show (resources/themes/<theme>/views/components/store/icon). */
    public const ICONS = ['drop', 'droplet', 'sparkle', 'moon', 'leaf', 'flask'];

    public array $translatable = ['name', 'description', 'ingredients'];

    protected $fillable = ['name', 'slug', 'description', 'ingredients', 'icon', 'image_id', 'sort_order', 'is_active'];

    protected $attributes = ['description' => null, 'ingredients' => null, 'icon' => null, 'image_id' => null, 'sort_order' => 0, 'is_active' => true];

    protected function casts(): array
    {
        return ['sort_order' => 'integer', 'is_active' => 'boolean'];
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }

    public function image(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Media::class, 'image_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    /** The key ingredients as a list ("Ceramides, Squalane" → ['Ceramides', 'Squalane']). */
    public function ingredientList(?string $locale = null): array
    {
        $text = (string) $this->getTranslation('ingredients', $locale ?? app()->getLocale(), true);

        return array_values(array_filter(array_map('trim', preg_split('/[,·\n]/u', $text))));
    }
}
