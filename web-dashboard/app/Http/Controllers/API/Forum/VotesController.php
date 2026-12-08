<?php

namespace App\Http\Controllers\API\Forum;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Votes;
use App\Models\Content;
use App\Models\UserNotification;
use Illuminate\Http\JsonResponse;

class VotesController extends Controller
{
    /** Simpan atau toggle vote pada konten forum. */
    public function store(Request $request, $forum): JsonResponse
    {
        $request->validate(['vote' => 'required|in:1,-1']);

        $userId = Auth::id();

        $content = Content::where('id', $forum)->where('content_type', 'forum')->first();
        if (!$content) {
            return response()->json(['success' => false, 'message' => 'Forum not found.'], 404);
        }

        $existingVote = Votes::where('content_id', $forum)->where('user_id', $userId)->first();

        if ($existingVote) {
            if ($existingVote->vote == $request->vote) {
                $existingVote->delete();
                return response()->json(['success' => true, 'message' => 'Vote removed successfully.', 'vote_value' => null]);
            }

            $existingVote->update(['vote' => $request->vote]);
            return response()->json(['success' => true, 'message' => 'Vote updated successfully.', 'data' => $existingVote, 'vote_value' => $existingVote->vote]);
        }

        $vote = Votes::create(['content_id' => $forum, 'user_id' => $userId, 'vote' => $request->vote]);

        if ($content->user_id !== $userId) {
            UserNotification::create([
                'user_id' => $content->user_id,
                'actor_id' => $userId,
                'content_id' => $content->id,
                'content_type' => 'forum',
                'type' => 'vote',
                'message' => Auth::user()->name . ' voted on your forum post.',
                'data' => json_encode(['vote' => $vote->vote, 'actor_name' => Auth::user()->name]),
            ]);
        }

        return response()->json(['success' => true, 'message' => 'Vote added successfully.', 'data' => $vote, 'vote_value' => $vote->vote], 201);
    }

    /** Update vote by id. */
    public function update(Request $request, $forum, $vote): JsonResponse
    {
        $validated = $request->validate(['vote' => 'required|in:1,-1']);
        $voteModel = $this->findOwnedVote($forum, $vote);

        if (!$voteModel) {
            return response()->json(['success' => false, 'message' => 'Vote not found.'], 404);
        }

        $voteModel->update(['vote' => $validated['vote']]);

        return response()->json(['success' => true, 'message' => 'Vote updated successfully.', 'data' => $voteModel]);
    }

    /** Hapus vote by id. */
    public function destroy($forum, $vote): JsonResponse
    {
        $voteModel = $this->findOwnedVote($forum, $vote);

        if (!$voteModel) {
            return response()->json(['success' => false, 'message' => 'Vote not found.'], 404);
        }

        $voteModel->delete();
        return response()->json(['success' => true, 'message' => 'Vote deleted successfully.']);
    }

    /**
     * Ambil vote milik user saat ini dalam forum valid; satu query terscope
     * mencegah IDOR lintas user/konten dan mengembalikan 404 tanpa bocor.
     */
    private function findOwnedVote($forum, $vote): ?Votes
    {
        return Votes::where('id', $vote)
            ->where('content_id', $forum)
            ->where('user_id', Auth::id())
            ->whereHas('content', function ($query) {
                $query->where('content_type', 'forum');
            })
            ->first();
    }
}
