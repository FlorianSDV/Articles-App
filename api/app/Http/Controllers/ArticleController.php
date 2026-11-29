<?php

namespace App\Http\Controllers;

use App\Http\Requests\ArticleRequest;
use App\Models\Article;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class ArticleController extends Controller
{
    use AuthorizesRequests;

    /**
     * List every article, newest first.
     *
     * @return Collection<int, Article>
     */
    public function index(): Collection
    {
        return Article::query()->latest('id')->get();
    }

    /**
     * Store a new article for the authenticated user.
     */
    public function store(ArticleRequest $request): JsonResponse
    {
        // safe() ensures only validated values are passed to the create method.
        // only(['title', 'body']) ensures only the title and body are passed to the create method.
        $article = $request->user()->articles()->create($request->safe()->only(['title', 'body']));

        return response()->json($article, 201);
    }

    /**
     * Update an article owned by the authenticated user.
     */
    public function update(ArticleRequest $request, Article $article): JsonResponse
    {
        $this->authorize('update', $article);

        $article->update($request->safe()->only(['title', 'body']));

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
