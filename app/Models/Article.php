<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasRichText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Translatable\HasTranslations;

/** A journal article (Content → Journal). */
class Article extends Model
{
    use Auditable, HasRichText, HasTranslations;

    public const STATUSES = ['draft', 'published'];

    public array $translatable = ['title', 'excerpt', 'body', 'takeaways', 'seo_title', 'seo_description'];

    /** Written in the admin's HTML editor; cleaned on save (HasRichText). */
    protected array $richText = ['body', 'takeaways'];

    protected $fillable = ['title', 'slug', 'excerpt', 'body', 'takeaways', 'article_category_id', 'image_id', 'author', 'reading_minutes', 'is_pick', 'status', 'published_at', 'seo_title', 'seo_description'];

    protected $attributes = [
        'excerpt' => null, 'body' => null, 'takeaways' => null, 'article_category_id' => null, 'image_id' => null,
        'author' => null, 'reading_minutes' => null, 'is_pick' => false, 'status' => 'draft', 'published_at' => null,
        'seo_title' => null, 'seo_description' => null,
    ];

    protected function casts(): array
    {
        return ['is_pick' => 'boolean', 'published_at' => 'datetime', 'reading_minutes' => 'integer'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ArticleCategory::class, 'article_category_id');
    }

    public function image(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'image_id');
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class)->withPivot('sort_order')->orderByPivot('sort_order');
    }

    /** Published and due: what the storefront shows, newest first. */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')->whereNotNull('published_at')->where('published_at', '<=', now())->latest('published_at')->latest('id');
    }

    public function isScheduled(): bool
    {
        return $this->status === 'published' && $this->published_at && $this->published_at->isFuture();
    }

    /** Minutes to read: the saved number, else worked out from the text (about 220 words a minute). */
    public function minutes(?string $locale = null): int
    {
        if ($this->reading_minutes) {
            return $this->reading_minutes;
        }
        $words = str_word_count(strip_tags((string) $this->getTranslation('body', $locale ?? app()->getLocale(), true)));

        return max(1, (int) ceil($words / 220));
    }
}
