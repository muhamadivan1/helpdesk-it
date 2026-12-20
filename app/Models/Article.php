<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Artikel basis pengetahuan (panduan swalayan) agar pengguna bisa
 * menyelesaikan masalah umum tanpa membuat tiket.
 */
class Article extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'slug', 'category_id', 'author_id', 'body', 'is_published'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saving(function (Article $article) {
            if (! $article->slug || $article->isDirty('title')) {
                $base = Str::slug($article->title) ?: 'artikel';
                $slug = $base;
                $i = 2;
                while (static::where('slug', $slug)->where('id', '!=', $article->id ?? 0)->exists()) {
                    $slug = "{$base}-".$i++;
                }
                $article->slug = $slug;
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /**
     * Pencarian full-text MySQL (mode boolean, awalan kata) dengan
     * cadangan LIKE untuk kata yang terlalu pendek atau database lain.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        $words = collect(preg_split('/\s+/', preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $term)))
            ->filter(fn ($w) => mb_strlen($w) >= 3);

        if ($query->getConnection()->getDriverName() === 'mysql' && $words->isNotEmpty()) {
            return $query->whereFullText(['title', 'body'], $words->map(fn ($w) => "{$w}*")->implode(' '), ['mode' => 'boolean']);
        }

        return $query->where(fn (Builder $q) => $q->where('title', 'like', "%{$term}%")->orWhere('body', 'like', "%{$term}%"));
    }
}
