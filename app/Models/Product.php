<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable([
    'category_id', 'name', 'slug', 'umkm_name', 'umkm_city', 'description', 'price', 'stock',
    'weight', 'unit', 'image', 'video_url', 'video_path', 'is_active', 'is_featured', 'sold_count',
])]
class Product extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'stock' => 'integer',
            'weight' => 'integer',
            'sold_count' => 'integer',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // slug unik otomatis dibuat dari nama produk
        static::saving(function (Product $product) {
            if ($product->isDirty('name') || blank($product->slug)) {
                $base = Str::slug($product->name);
                $slug = $base;
                $i = 2;
                while (static::withTrashed()->where('slug', $slug)->whereKeyNot($product->getKey())->exists()) {
                    $slug = "{$base}-{$i}";
                    $i++;
                }
                $product->slug = $slug;
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /* ---------- Relasi ---------- */

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /* ---------- Accessor / helper ---------- */

    public function imageUrl(): ?string
    {
        return media_url($this->image);
    }

    public function videoUrl(): ?string
    {
        return media_url($this->video_path);
    }

    public function youtubeEmbed(): ?string
    {
        return youtube_embed($this->video_url);
    }

    public function hasVideo(): bool
    {
        return filled($this->video_path) || filled($this->youtubeEmbed());
    }

    public function isInStock(): bool
    {
        return $this->stock > 0;
    }

    public function isLowStock(): bool
    {
        return $this->stock > 0 && $this->stock <= 5;
    }

    /* ---------- Scope ---------- */

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function scopeFilter(Builder $query, array $filters): void
    {
        $query
            ->when($filters['q'] ?? null, fn (Builder $q, $term) => $q->where(function (Builder $q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('umkm_name', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%");
            }))
            ->when($filters['kategori'] ?? null, fn (Builder $q, $slug) => $q->whereHas('category', fn ($c) => $c->where('slug', $slug)))
            ->when($filters['min'] ?? null, fn (Builder $q, $min) => $q->where('price', '>=', (int) $min))
            ->when($filters['max'] ?? null, fn (Builder $q, $max) => $q->where('price', '<=', (int) $max));

        match ($filters['urut'] ?? 'terbaru') {
            'termurah' => $query->orderBy('price'),
            'termahal' => $query->orderByDesc('price'),
            'terlaris' => $query->orderByDesc('sold_count'),
            default => $query->latest(),
        };
    }
}
