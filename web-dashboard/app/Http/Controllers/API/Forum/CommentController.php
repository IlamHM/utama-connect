<?php

namespace App\Http\Controllers\API\Forum;

use App\Http\Controllers\Controller;
use App\Http\Resources\CommentsResource;
use App\Models\Comments;
use App\Models\Content;
use App\Models\UserNotification;
use App\Services\SentimentAnalyzer;
use App\Services\SentimentLogger;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class CommentController extends Controller
{
    public function __construct(protected SentimentAnalyzer $sentiment)
    {
        $this->middleware('auth');
        $this->middleware('permission:create-comment-forum', ['only' => ['store']]);
        $this->middleware('permission:delete-comment-forum', ['only' => ['destroy']]);
    }

    /** Simpan komentar baru pada post forum. */
    public function store(Request $request, $forumId): JsonResponse
    {
        $forum = Content::where('id', $forumId)->where('content_type', 'forum')->first();

        if (!$forum) {
            return response()->json(['error' => 'Forum not found'], 404);
        }

        $validated = $request->validate([
            'comment' => 'required|string|max:500',
        ]);

        // Analisis sentiment komentar untuk rating post.
        $analysis = $this->sentiment->analyze($validated['comment']);
        ['sentiment' => $sentiment] = $analysis;

        // Create the comment
        $comment = Comments::create([
            'user_id' => Auth::id(),
            'content_id' => $forumId,
            'comment' => $validated['comment'],
            'sentiment' => $sentiment,
        ]);

        SentimentLogger::logResult('COMMENT', $comment->id, $validated['comment'], $analysis, Auth::id());

        // Notifikasi pemilik forum (jika bukan pelaku).
        if ($forum->user_id !== Auth::id()) {
            UserNotification::create([
                'user_id' => $forum->user_id,
                'actor_id' => Auth::id(),
                'content_id' => $forum->id,
                'content_type' => 'forum',
                'type' => 'comment',
                'message' => Auth::user()->name . ' commented on your forum post.',
                'data' => json_encode([
                    'comment_id' => $comment->id,
                    'comment' => $comment->comment,
                    'actor_name' => Auth::user()->name,
                ]),
            ]);
        }

        return response()->json([
            'message' => 'Comment created successfully',
            'data' => new CommentsResource($comment),
        ], 201);
    }

    /** Update komentar milik user pada post forum. */
    public function update(Request $request, $forumId, $commentId): JsonResponse
    {
        $forum = Content::where('id', $forumId)->where('content_type', 'forum')->first();

        if (!$forum) {
            return response()->json(['error' => 'Forum not found'], 404);
        }

        $comment = Comments::where('content_id', $forum->id)->find($commentId);

        if (!$comment) {
            return response()->json(['error' => 'Comment not found'], 404);
        }

        if ($comment->user_id !== Auth::id() && !Auth::user()->hasRole('Admin')) {
            return response()->json(['error' => 'Comment not found'], 404);
        }

        $validated = $request->validate([
            'comment' => 'required|string|max:500',
        ]);

        $analysis = $this->sentiment->analyze($validated['comment']);
        ['sentiment' => $sentiment] = $analysis;

        $comment->update([
            'comment' => $validated['comment'],
            'sentiment' => $sentiment,
        ]);

        SentimentLogger::logResult('COMMENT', $comment->id, $validated['comment'], $analysis, Auth::id());

        return response()->json([
            'message' => 'Comment updated successfully',
            'data' => new CommentsResource($comment),
        ]);
    }

    public function destroy($forumId, $commentId): JsonResponse
    {
        $forum = Content::where('id', $forumId)->where('content_type', 'forum')->first();

        if (!$forum) {
            return response()->json(['error' => 'Forum not found'], 404);
        }

        $comment = Comments::where('content_id', $forumId)->find($commentId);

        if (!$comment) {
            return response()->json(['error' => 'Comment not found'], 404);
        }

        // Ownership check (fix IDOR): penulis komentar, pemilik post, atau admin.
        $isCommentAuthor = $comment->user_id === Auth::id();
        $isPostOwner = $forum->user_id === Auth::id();

        if (!$isCommentAuthor && !$isPostOwner && !Auth::user()->hasRole('Admin')) {
            return response()->json(['error' => 'Comment not found'], 404);
        }

        // Hapus juga vote komentar (comment_votes) - tanpa orphan.
        $comment->deleteWithDependents();

        return response()->json([
            'message' => 'Comment deleted successfully',
        ]);
    }
}
