<?php

namespace App\Models;

use App\Services\ArticleBodySanitizer;
use App\Services\ArticleImage;
use Database\Factories\ArticleFactory;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable(['title', 'content'])]
#[Hidden(['image_path'])]
#[Appends(['image_url'])]
class Article extends Model
{
    /** @use HasFactory<ArticleFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::deleting(function (Article $article): void {
            app(ArticleImage::class)->delete($article->image_path);
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Store the article content as sanitized HTML.
     *
     * @return Attribute<string, string>
     */
    protected function content(): Attribute
    {
        return Attribute::set(
            fn (string $value): string => app(ArticleBodySanitizer::class)->sanitize($value),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $values = parent::toArray();

        $values['content'] = app(ArticleBodySanitizer::class)->sanitize((string) $values['content']);

        return $values;
    }

    /**
     * @return Attribute<string|null, never>
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            if (! is_string($this->image_path) || $this->image_path === '') {
                return null;
            }

            return Storage::disk('public')->url($this->image_path);
        });
    }

    /**
     * Limit the query to articles whose title or content contains the term.
     *
     * @param  Builder<Article>  $query
     */
    public function scopeWhereTitleOrBodyContains(Builder $query, string $term): void
    {
        $like = '%'.addcslashes($term, '%_\\').'%';

        $query->where(function (Builder $query) use ($like): void {
            $query->whereRaw("title like ? escape '\\'", [$like])
                ->orWhereRaw("content like ? escape '\\'", [$like]);
        });
    }
}
