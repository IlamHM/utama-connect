<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Http\Resources\UsersResource;
use App\Models\Content;
use App\Models\Friends;
use App\Models\Folder;
use App\Models\UserProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    public function me(Request $request): JsonResponse
    {
        $user = Auth::user()->load('profile');
        return response()->json(['success' => true, 'data' => new UsersResource($user)]);
    }

    public function show($id): JsonResponse
    {
        $user = User::with('profile')->find($id);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'User not found'], 404);
        }

        $followed = Friends::where('user_id_1', Auth::id())
            ->where('user_id_2', $id)
            ->exists();

        $isSelf = Auth::id() === (int) $id;
        $data = new UsersResource($user);
        return response()->json(['success' => true, 'data' => array_merge($data->toArray(request()), ['followed' => $followed, 'is_self' => $isSelf])]);
    }

    public function update(Request $request): JsonResponse
    {
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|required|string|max:255',
            'email' => 'sometimes|required|email|max:255|unique:users,email,' . $user->id,
            'bio' => 'sometimes|nullable|string|max:500',
            'major' => 'sometimes|nullable|string|max:255',
            'profile_picture' => 'sometimes|nullable',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $user->fill($request->only(['name', 'email']));
        $user->save();

        $profilePictureValue = optional($user->profile)->profile_picture ?? null;

        if ($request->hasFile('profile_picture')) {
            $file = $request->file('profile_picture');
            $maxSize = match ($file->getClientMimeType()) {
                'image/png', 'image/jpg', 'image/jpeg', 'image/gif' => 5 * 1024 * 1024,
                default => 10 * 1024 * 1024,
            };

            if ($file->getSize() > $maxSize) {
                return response()->json(['success' => false, 'message' => 'Profile photo is too large.'], 422);
            }

            $extension = $file->getClientOriginalExtension();
            $filename = time() . '.' . $extension;
            $folder = rtrim(Folder::where('user_id', Auth::id())->value('dir') ?? '', '/');
            if (!$folder) {
                return response()->json(['success' => false, 'message' => 'Upload folder not found.'], 404);
            }

            $folderPath = $folder . '/profile';
            $stored = $file->storeAs($folderPath, $filename, 'public');
            $profilePictureValue = 'storage/' . $stored;

            if ($user->profile && $user->profile->profile_picture && !preg_match('/^https?:\/\//', $user->profile->profile_picture) && file_exists(public_path($user->profile->profile_picture))) {
                @unlink(public_path($user->profile->profile_picture));
            }
        } elseif ($request->filled('profile_picture')) {
            $profilePictureValue = $request->input('profile_picture');
        }

        UserProfile::updateOrCreate(
            ['user_id' => $user->id],
            [
                'bio' => $request->input('bio', optional($user->profile)->bio ?? null),
                'major' => $request->input('major', optional($user->profile)->major ?? null),
                'profile_picture' => $profilePictureValue,
            ]
        );

        return response()->json(['success' => true, 'message' => 'Profile updated successfully', 'data' => new UsersResource($user->fresh()->load('profile'))]);
    }

    public function posts(Request $request): JsonResponse
    {
        $user = Auth::user();
        // Kecualikan konten hidden oleh moderasi dari daftar post penulis.
        $posts = Content::where('user_id', $user->id)->notHidden()->paginate(10);

        $posts->getCollection()->transform(function ($item) {
            if (!empty($item->media)) {
                $item->media = asset($item->media);
            }
            return $item;
        });

        return response()->json(['success' => true, 'data' => $posts]);
    }

    public function destroyPost($postId): JsonResponse
    {
        // Ownership check ada; deletion via model agar comment_votes tidak orphan.
        $post = Content::find($postId);
        if (!$post || $post->user_id !== Auth::id()) {
            return response()->json(['success' => false, 'message' => 'Post not found or unauthorized'], 404);
        }

        $post->deleteWithDependents();

        if ($post->media && \Illuminate\Support\Facades\File::exists(public_path($post->media))) {
            \Illuminate\Support\Facades\File::delete(public_path($post->media));
        }

        return response()->json(['success' => true, 'message' => 'Post deleted successfully']);
    }

    public function follow($id): JsonResponse
    {
        if (Auth::id() === (int) $id) {
            return response()->json(['success' => false, 'message' => 'Cannot follow yourself'], 400);
        }

        Friends::updateOrCreate(
            ['user_id_1' => Auth::id(), 'user_id_2' => $id],
            ['status' => 'followed']
        );

        return response()->json(['success' => true, 'message' => 'User followed successfully']);
    }

    public function unfollow($id): JsonResponse
    {
        $deleted = Friends::where('user_id_1', Auth::id())
            ->where('user_id_2', $id)
            ->delete();

        return response()->json(['success' => true, 'message' => $deleted ? 'User unfollowed successfully' : 'Already not following']);
    }

    public function followStatus($id): JsonResponse
    {
        $followed = Friends::where('user_id_1', Auth::id())
            ->where('user_id_2', $id)
            ->exists();

        return response()->json(['success' => true, 'data' => ['followed' => $followed]]);
    }
}
