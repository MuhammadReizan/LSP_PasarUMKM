<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable([
    'user_id', 'title', 'slug', 'excerpt', 'content', 'image', 'video_url',
    'type', 'is_pinned', 'is_published', 'published_at',
])]
class Announcement extends Model
{
    public const TYPES = [
        'info' => 'Informasi',
        'promo' => 'Promo',
        'penting' => 'Penting',
    ];

    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Announcement $announcement) {
            if ($announcement->isDirty('title') || blank($announcement->slug)) {
                $base = Str::slug($announcement->title);
                $slug = $base;
                $i = 2;
                while (static::where('slug', $slug)->whereKeyNot($announcement->getKey())->exists()) {
                    $slug = "{$base}-{$i}";
                    $i++;
                }
                $announcement->slug = $slug;
            }

            if (blank($announcement->excerpt)) {
                $announcement->excerpt = Str::limit(strip_tags($announcement->content), 160);
            }

            if ($announcement->is_published && blank($announcement->published_at)) {
                $announcement->published_at = now();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function imageUrl(): ?string
    {
        return media_url($this->image);
    }

    public function youtubeEmbed(): ?string
    {
        return youtube_embed($this->video_url);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? 'Informasi';
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true)
            ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderByDesc('is_pinned')->orderByDesc('published_at');
    }
}
