<?php

namespace App\Http\Controllers\API\Feeds;

use App\Http\Controllers\Controller;
use App\Http\Resources\CommentsResource;
use App\Http\Requests\StoreCommentRequest;
use App\Http\Requests\UpdateCommentRequest;
use App\Models\Categories;
use App\Models\Content;
use App\Models\Comments;
use App\Models\UserNotification;
use App\Services\SentimentAnalyzer;
use App\Services\SentimentLogger;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class CommentController extends Controller
{
    public function __construct(protected SentimentAnalyzer $sentiment)
    {
    }

    public function index($feed): JsonResponse
    {
        $content = Content::where('id', $feed)->where('content_type', 'feeds')->first();

        if (!$content) {
            return response()->json([
                'success' => false,
                'message' => 'Feed not found or invalid content type.',
            ], 404);
        }

        $comments = Comments::where('content_id', $feed)->get();

        return response()->json([
            'success' => true,
            'message' => 'Comments retrieved successfully.',
            'data' => CommentsResource::collection($comments),
        ]);
    }

    /** Store or update a comment on a feed (id present = update). */
    public function store(Request $request, $feed): JsonResponse
    {
        $content = Content::where('id', $feed)->where('content_type', 'feeds')->first();

        if (!$content) {
            return response()->json([
                'success' => false,
                'message' => 'Feed not found or invalid content type.',
            ], 404);
        }

        $validated = $request->validate([
            'id' => 'nullable|exists:comments,id',
            'comment' => 'required|string|max:500',
        ]);

        if ($request->has('id')) {
            $comment = Comments::where('id', $validated['id'])->where('content_id', $feed)->first();

            if ($comment) {
                // Ownership check (fix IDOR): hanya penulis komentar / admin yang boleh edit.
                if ($comment->user_id !== Auth::id() && !Auth::user()->hasRole('Admin')) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Comment not found for the specified feed.',
                    ], 404);
                }

                // Analisis ulang sentiment agar rating post tetap konsisten.
                $analysis = $this->sentiment->analyze($validated['comment']);
                ['sentiment' => $sentiment] = $analysis;

                $comment->update([
                    'comment' => $validated['comment'],
                    'sentiment' => $sentiment,
                ]);

                SentimentLogger::logResult('COMMENT', $comment->id, $validated['comment'], $analysis, Auth::id());

                return response()->json([
                    'success' => true,
                    'message' => 'Comment updated successfully.',
                    'data' => new CommentsResource($comment->fresh()),
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Comment not found for the specified feed.',
                ], 404);
            }
        }

        // Analisis sentiment komentar untuk rating post.
        $analysis = $this->sentiment->analyze($validated['comment']);
        ['sentiment' => $sentiment] = $analysis;

        $comment = Comments::create([
            'user_id' => Auth::id(),
            'content_id' => $feed,
            'comment' => $validated['comment'],
            'sentiment' => $sentiment,
        ]);

        SentimentLogger::logResult('COMMENT', $comment->id, $validated['comment'], $analysis, Auth::id());

        if ($content->user_id !== Auth::id()) {
            UserNotification::create([
                'user_id' => $content->user_id,
                'actor_id' => Auth::id(),
                'content_id' => $content->id,
                'content_type' => 'feeds',
                'type' => 'comment',
                'message' => Auth::user()->name . ' commented on your feed post.',
                'data' => json_encode([
                    'comment_id' => $comment->id,
                    'comment' => $comment->comment,
                    'actor_name' => Auth::user()->name,
                ]),
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Comment created successfully.',
            'data' => new CommentsResource($comment),
        ], 201);
    }

    public function show($feed, $comment): JsonResponse
    {
        $comment = Comments::where('content_id', $feed)->find($comment);

        if (!$comment) {
            return response()->json([
                'success' => false,
                'message' => 'Comment not found for the specified feed.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Comment retrieved successfully.',
            'data' => $comment,
        ]);
    }

    public function destroy($feed, $comment): JsonResponse
    {
        $comment = Comments::where('content_id', $feed)->find($comment);

        if (!$comment) {
            return response()->json([
                'success' => false,
                'message' => 'Comment not found for the specified feed.',
            ], 404);
        }

        // Ownership check (fix IDOR): penulis komentar, pemilik post, atau admin.
        $post = Content::find($feed);
        $isCommentAuthor = $comment->user_id === Auth::id();
        $isPostOwner = $post && $post->user_id === Auth::id();

        if (!$isCommentAuthor && !$isPostOwner && !Auth::user()->hasRole('Admin')) {
            return response()->json([
                'success' => false,
                'message' => 'Comment not found for the specified feed.',
            ], 404);
        }

        // Hapus juga vote komentar (comment_votes) - tanpa orphan.
        $comment->deleteWithDependents();

        return response()->json([
            'success' => true,
            'message' => 'Comment deleted successfully.',
        ]);
    }
}
