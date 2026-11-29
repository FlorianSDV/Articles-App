<?php

namespace App\Models;

use App\Services\ArticleBodySanitizer;
use Database\Factories\ArticleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['title', 'body'])]
class Article extends Model
{
    /** @use HasFactory<ArticleFactory> */
    use HasFactory;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $values = parent::toArray();

        $values['body'] = app(ArticleBodySanitizer::class)->sanitize((string) $values['body']);

        return $values;
    }

    /**
     * Limit the query to articles whose title or body contains the term.
     *
     * @param  Builder<Article>  $query
     */
    public function scopeWhereTitleOrBodyContains(Builder $query, string $term): void
    {
        $like = '%'.addcslashes($term, '%_\\').'%';

        $query->where(function (Builder $query) use ($like): void {
            $query->whereRaw("title like ? escape '\\'", [$like])
                ->orWhereRaw("body like ? escape '\\'", [$like]);
        });
    }
}
