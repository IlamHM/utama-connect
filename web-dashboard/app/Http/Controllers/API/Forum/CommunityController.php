<?php

namespace App\Http\Controllers\API\Forum;

use App\Http\Controllers\Controller;
use App\Models\CommunityMember;
use App\Models\Content;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class CommunityController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    public function join(Request $request, $forumId): JsonResponse
    {
        $forum = Content::where('id', $forumId)->where('content_type', 'forum')->first();
        if (!$forum) {
            return response()->json([ 'success' => false, 'message' => 'Forum not found' ], 404);
        }

        $member = CommunityMember::firstOrCreate([
            'user_id' => Auth::id(),
            'content_id' => $forumId,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Joined community successfully.',
            'data' => [
                'forum_id' => $forumId,
                'joined_at' => $member->joined_at,
            ],
        ]);
    }

    public function leave(Request $request, $forumId): JsonResponse
    {
        $forum = Content::where('id', $forumId)->where('content_type', 'forum')->first();
        if (!$forum) {
            return response()->json([ 'success' => false, 'message' => 'Forum not found' ], 404);
        }

        $deleted = CommunityMember::where('user_id', Auth::id())
            ->where('content_id', $forumId)
            ->delete();

        return response()->json([
            'success' => true,
            'message' => $deleted ? 'Left community successfully.' : 'Not a member.',
        ]);
    }

    public function status(Request $request, $forumId): JsonResponse
    {
        $forum = Content::where('id', $forumId)->where('content_type', 'forum')->first();
        if (!$forum) {
            return response()->json([ 'success' => false, 'message' => 'Forum not found' ], 404);
        }

        $joined = CommunityMember::where('user_id', Auth::id())
            ->where('content_id', $forumId)
            ->exists();

        return response()->json([
            'success' => true,
            'data' => [
                'joined' => $joined,
            ],
        ]);
    }
}
