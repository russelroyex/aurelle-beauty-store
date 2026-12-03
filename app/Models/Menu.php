<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Menu extends Model
{
    protected $fillable = ['handle', 'name'];

    public function items(): HasMany
    {
        return $this->hasMany(MenuItem::class)->orderBy('sort_order');
    }

    /**
     * Remove every item of this menu. Sub-items are detached first: a single DELETE over rows
     * that cascade onto each other (parent_id) stops part-way on MySQL 8.
     */
    public function clearItems(): void
    {
        MenuItem::query()->where('menu_id', $this->id)->update(['parent_id' => null]);
        MenuItem::query()->where('menu_id', $this->id)->delete();
    }

    /** Top-level active items with their active children. */
    public function tree(): HasMany
    {
        return $this->items()
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->with(['children' => fn ($q) => $q->where('is_active', true)]);
    }
}
