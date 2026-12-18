<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CommentResource;
use App\Models\Comment;
use App\Models\Laureate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $comments = Comment::whereHas('laureate')
            ->with(['user', 'laureate.user'])
            ->latest()
            ->get();

        return CommentResource::collection($comments);
    }

    public function show(Comment $comment): CommentResource
    {
        abort_unless($comment->laureate()->exists(), 404);

        return new CommentResource($comment->load(['user', 'laureate.user']));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'laureate_id' => ['required', 'integer', 'exists:laureates,id'],
            'body' => ['required', 'string', 'min:2', 'max:1000'],
        ]);

        // The global SoftDeletes scope excludes deleted laureates.
        $laureate = Laureate::findOrFail($data['laureate_id']);

        $comment = $laureate->comments()->create([
            'body' => $data['body'],
            'user_id' => $request->user()->id,
        ]);

        return (new CommentResource($comment->load(['user', 'laureate.user'])))
            ->response()->setStatusCode(201);
    }

    public function update(Request $request, Comment $comment): CommentResource
    {
        abort_unless($comment->laureate()->exists(), 404);
        abort_unless(
            $request->user()->is_admin || $comment->user_id === $request->user()->id,
            403
        );

        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:1000'],
        ]);

        $comment->update(['body' => $data['body']]);

        return new CommentResource($comment->refresh()->load(['user', 'laureate.user']));
    }
}
