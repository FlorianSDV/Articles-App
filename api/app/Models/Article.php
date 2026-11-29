<?php

namespace App\Models;

use App\Services\ArticleBodySanitizer;
use Database\Factories\ArticleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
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
}
