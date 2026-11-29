<?php

namespace App\Http\Controllers;

use App\Http\Requests\ArticleRequest;
use App\Models\Article;
use App\Services\ArticleImage;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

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
    public function store(ArticleRequest $request, ArticleImage $images): JsonResponse
    {
        $article = DB::transaction(function () use ($request, $images): Article {
            // safe() ensures only validated values are passed to the create method.
            // only(['title', 'body']) ensures only the title and body are passed to the create method.
            $article = $request->user()->articles()->create($request->safe()->only(['title', 'body']));

            $this->syncImage($request, $article, $images);

            return $article;
        });

        return response()->json($article, 201);
    }

    /**
     * Update an article owned by the authenticated user.
     */
    public function update(ArticleRequest $request, Article $article, ArticleImage $images): JsonResponse
    {
        $this->authorize('update', $article);

        DB::transaction(function () use ($request, $article, $images): void {
            $article->update($request->safe()->only(['title', 'body']));

            $this->syncImage($request, $article, $images);
        });

        return response()->json($article);
    }

    /**
     * Store a replacement image, or remove the current one.
     */
    private function syncImage(ArticleRequest $request, Article $article, ArticleImage $images): void
    {
        $uploaded = $request->image('image');

        if ($uploaded !== null) {
            $previous = $article->image_path;
            $path = $images->store($uploaded);

            $article->forceFill(['image_path' => $path])->save();

            if (is_string($previous) && $previous !== '' && $previous !== $path) {
                $images->delete($previous);
            }

            return;
        }

        if ($request->boolean('remove_image') && is_string($article->image_path) && $article->image_path !== '') {
            $images->delete($article->image_path);
            $article->forceFill(['image_path' => null])->save();
        }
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
