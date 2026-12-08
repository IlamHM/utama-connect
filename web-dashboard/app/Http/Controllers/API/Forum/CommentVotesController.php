<?php

namespace App\Http\Controllers\API\Forum;

use App\Http\Controllers\Controller;
use App\Models\CommentVote;
use App\Models\Comments;
use App\Models\Content;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Up/down vote pada satu komentar (reply) forum.
 * Transisi: vote baru -> create; panah sama -> hapus (toggle off); panah beda -> ganti arah.
 */
class CommentVotesController extends Controller
{
    public function store(Request $request, $forum, $comment): JsonResponse
    {
        $request->validate(['vote' => 'required|in:1,-1']);

        // Komentar harus milik post forum ini.
        $commentModel = Comments::where('content_id', $forum)->find($comment);
        if (!$commentModel || !Content::where('id', $forum)->where('content_type', 'forum')->exists()) {
            return response()->json(['success' => false, 'message' => 'Comment not found.'], 404);
        }

        $userId = Auth::id();
        $vote = (int) $request->vote;
        $existing = CommentVote::where('comment_id', $comment)->where('user_id', $userId)->first();

        if ($existing) {
            if ((int) $existing->vote === $vote) {
                $existing->delete();
                return $this->summary($comment, null);
            }
            $existing->update(['vote' => $vote]);
            return $this->summary($comment, $vote);
        }

        CommentVote::create(['comment_id' => $comment, 'user_id' => $userId, 'vote' => $vote]);
        return $this->summary($comment, $vote, 201);
    }

    /** Tally terbaru agar klien bisa rekonsiliasi optimistic update. */
    private function summary($commentId, ?int $myVote, int $status = 200): JsonResponse
    {
        $votes = CommentVote::where('comment_id', $commentId)->get();

        return response()->json([
            'success' => true,
            'vote_value' => $myVote,                                     // 1 | -1 | null
            'user_vote' => $myVote === 1 ? 'up' : ($myVote === -1 ? 'down' : null),
            'vote_up_count' => $votes->where('vote', 1)->count(),
            'vote_down_count' => $votes->where('vote', -1)->count(),
        ], $status);
    }
}
