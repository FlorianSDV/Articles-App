<?php

namespace App\Http\Controllers;

use App\Http\Requests\ArticleRequest;
use App\Http\Requests\IndexArticleRequest;
use App\Models\Article;
use App\Models\User;
use App\Services\ArticleImage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class ArticleController extends Controller
{
    use AuthorizesRequests;

    /**
     * List articles, newest first.
     *
     * An optional search term matches the title or the content.
     * Optional user ids limit the list to articles by those people.
     * Optional from and to dates limit the list to articles written on those days, inclusive.
     *
     * @return Collection<int, Article>
     */
    public function index(IndexArticleRequest $request): Collection
    {
        $search = $request->string('search')->trim()->value();
        /** @var list<int|string> $userIds */
        $userIds = $request->validated('user_ids', []);
        /** @var string|null $from */
        $from = $request->validated('from');
        /** @var string|null $to */
        $to = $request->validated('to');

        return Article::query()
            ->with('user:id,name')
            ->when($search !== '', fn (Builder $query) => $query->whereTitleOrBodyContains($search))
            ->when($userIds !== [], fn (Builder $query) => $query->whereIn('user_id', $userIds))
            ->when(is_string($from), fn (Builder $query) => $query->whereDate('created_at', '>=', $from))
            ->when(is_string($to), fn (Builder $query) => $query->whereDate('created_at', '<=', $to))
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
    public function store(ArticleRequest $request, ArticleImage $images): JsonResponse
    {
        $article = DB::transaction(function () use ($request, $images): Article {
            // safe() ensures only validated values are passed to the create method.
            // only(['title', 'content']) ensures only the title and content are passed to the create method.
            $article = $request->user()->articles()->create($request->safe()->only(['title', 'content']));

            $this->syncImage($request, $article, $images);

            return $article;
        });

        $article->load('user:id,name');

        return response()->json($article, 201);
    }

    /**
     * Update an article owned by the authenticated user.
     */
    public function update(ArticleRequest $request, Article $article, ArticleImage $images): JsonResponse
    {
        $this->authorize('update', $article);

        DB::transaction(function () use ($request, $article, $images): void {
            $article->update($request->safe()->only(['title', 'content']));

            $this->syncImage($request, $article, $images);
        });

        $article->load('user:id,name');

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
