<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Article extends Model
{
    protected $fillable = [
        'title', 'slug', 'excerpt', 'body', 'cover_image_path', 'cover_image_alt',
        'category', 'author_id', 'created_by', 'status', 'seo_title',
        'meta_description', 'canonical_url', 'published_at',
    ];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function isSubstantiveForIndexing(): bool
    {
        $bodyWithoutImages = preg_replace('/!\[[^\]]*\]\([^)]*\)/u', ' ', $this->body) ?? $this->body;
        $plainText = strip_tags($bodyWithoutImages);
        preg_match_all('/[\p{L}\p{N}]+/u', $plainText, $words);
        preg_match_all('/^##\s+\S+/mu', $this->body, $sectionHeadings);

        return count($words[0]) >= 250 && count($sectionHeadings[0]) >= 2;
    }
}
