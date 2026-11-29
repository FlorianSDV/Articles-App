<?php

namespace App\Http\Controllers;

use App\Http\Requests\ArticleRequest;
use App\Http\Requests\IndexArticleRequest;
use App\Models\Article;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class ArticleController extends Controller
{
    use AuthorizesRequests;

    /**
     * List articles, newest first.
     *
     * An optional search term matches the title or the body.
     * Optional user ids limit the list to articles by those people.
     *
     * @return Collection<int, Article>
     */
    public function index(IndexArticleRequest $request): Collection
    {
        $search = $request->string('search')->trim()->value();
        /** @var list<int|string> $userIds */
        $userIds = $request->validated('user_ids', []);

        return Article::query()
            ->with('user:id,name')
            ->when($search !== '', fn (Builder $query) => $query->whereTitleOrBodyContains($search))
            ->when($userIds !== [], fn (Builder $query) => $query->whereIn('user_id', $userIds))
            ->latest('id')
            ->get();
    }

    /**
     * List people who have written at least one article, by name.
     *
     * @return Collection<int, User>
     */
    public function authors(): Collection
    {
        return User::query()
            ->whereHas('articles')
            ->orderBy('name')
            ->orderBy('id')
            ->get(['id', 'name']);
    }

    /**
     * Store a new article for the authenticated user.
     */
    public function store(ArticleRequest $request): JsonResponse
    {
        // safe() ensures only validated values are passed to the create method.
        // only(['title', 'body']) ensures only the title and body are passed to the create method.
        $article = $request->user()->articles()->create($request->safe()->only(['title', 'body']));
        $article->load('user:id,name');

        return response()->json($article, 201);
    }

    /**
     * Update an article owned by the authenticated user.
     */
    public function update(ArticleRequest $request, Article $article): JsonResponse
    {
        $this->authorize('update', $article);

        $article->update($request->safe()->only(['title', 'body']));
        $article->load('user:id,name');

        return response()->json($article);
    }

    /**
     * Delete an article owned by the authenticated user.
     */
    public function destroy(Article $article): Response
    {
        $this->authorize('delete', $article);

        $article->delete();

        return response()->noContent();
    }
}
