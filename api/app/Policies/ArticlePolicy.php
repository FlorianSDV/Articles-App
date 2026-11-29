<?php

namespace App\Policies;

use App\Models\Article;
use App\Models\User;

class ArticlePolicy
{
    /**
     * Determine whether the user owns the article.
     */
    public function update(User $user, Article $article): bool
    {
        return $user->id === $article->user_id;
    }
}
