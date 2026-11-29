<?php

namespace App\Policies;

use App\Models\Article;
use App\Models\User;

class ArticlePolicy
{
    /**
     * Determine whether the user can update the article.
     */
    public function update(User $user, Article $article): bool
    {
        return $this->owner($user, $article);
    }

    /**
     * Determine whether the user can delete the article.
     */
    public function delete(User $user, Article $article): bool
    {
        return $this->owner($user, $article);
    }

    /**
     * Determine whether the user is the owner of the article.
     */
    private function owner(User $user, Article $article): bool
    {
        return $user->id === $article->user_id;
    }
}
