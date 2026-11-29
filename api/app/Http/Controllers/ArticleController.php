<?php

namespace App\Http\Controllers;

use App\Http\Requests\ArticleRequest;
use Illuminate\Http\JsonResponse;

class ArticleController extends Controller
{
    /**
     * Store a new article for the authenticated user.
     */
    public function store(ArticleRequest $request): JsonResponse
    {
        $article = $request->user()->articles()->create($request->safe()->only(['title', 'body']));

        return response()->json($article, 201);
    }
}
