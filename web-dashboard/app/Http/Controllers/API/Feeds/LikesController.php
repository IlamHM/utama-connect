<?php

namespace App\Http\Controllers\API\Feeds;

use App\Http\Controllers\Controller;
use App\Models\Likes;
use App\Models\Content;
use App\Models\UserNotification;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class LikesController extends Controller
{
    /** Toggle like pada sebuah feed. */
    public function store(Request $request, $feed): JsonResponse
    {
        $content = Content::where('id', $feed)->where('content_type', 'feeds')->first();

        if (!$content) {
            return response()->json([
                'success' => false,
                'message' => 'Feed not found or invalid content type.',
            ], 404);
        }

        $existingLike = Likes::where('content_id', $feed)
            ->where('user_id', Auth::id())
            ->first();

        if ($existingLike) {
            $existingLike->delete();

            return response()->json([
                'success' => true,
                'message' => 'Like removed successfully.',
            ]);
        } else {
            $like = Likes::create([
                'content_id' => $feed,
                'user_id' => Auth::id(),
            ]);

            if ($content->user_id !== Auth::id()) {
                UserNotification::create([
                    'user_id' => $content->user_id,
                    'actor_id' => Auth::id(),
                    'content_id' => $content->id,
                    'content_type' => 'feeds',
                    'type' => 'like',
                    'message' => Auth::user()->name . ' liked your feed post.',
                    'data' => json_encode([
                        'feed_title' => $content->title,
                        'actor_name' => Auth::user()->name,
                    ]),
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Like added successfully.',
                'data' => $like,
            ]);
        }
    }

    public function destroy($feed, $like): JsonResponse
    {
        $likes = Likes::where('content_id', $feed)->find($like);

        if (!$likes) {
            return response()->json([
                'success' => false,
                'message' => 'Like not found.',
            ], 404);
        }

        $likes->delete();

        return response()->json([
            'success' => true,
            'message' => 'Like deleted successfully.',
            'data' => $likes,
        ]);
    }
}
