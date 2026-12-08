<?php

namespace App\Http\Controllers\API\Forum;

use App\Http\Controllers\Controller;
use App\Http\Resources\ForumResource;
use App\Http\Requests\StoreForumRequest;
use App\Http\Requests\UpdateForumRequest;
use App\Models\Content;
use App\Models\Votes;
use App\Models\Categories;
use App\Models\Folder;
use App\Services\SentimentAnalyzer;
use App\Services\SentimentLogger;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\File;

class ContentController extends Controller
{
    public function __construct(protected SentimentAnalyzer $sentiment)
    {
        $this->middleware('auth');
        $this->middleware('permission:view-forum|create-forum|edit-forum|delete-forum', ['only' => ['index', 'show']]);
        $this->middleware('permission:create-forum', ['only' => ['store']]);
        $this->middleware('permission:edit-forum|delete-forum', ['only' => ['update']]);
        $this->middleware('permission:delete-forum', ['only' => ['destroy']]);
    }

    /** List konten forum dengan hitungan vote up/down. */
    public function index(Request $request)
    {
        $this->authorize('view-forum', Content::class);

        $contentQuery = $this->forumQuery()
            ->notHidden()
            ->withRating('forum') // adds a computed `rating` column
            ->withCount([
                'votes as vote_up_count' => function ($query) {
                    $query->where('vote', '1');
                },
                'votes as vote_down_count' => function ($query) {
                    $query->where('vote', '-1');
                },
                'comments as comments_count',
            ]);

        $this->applyFilters($contentQuery, $request);
        $this->applySorting($contentQuery, $request);

        $forums = $contentQuery->paginate(10);

        return ForumResource::collection($forums);
    }

    /** Filter `?search=` (title/content), `?tag=`, `?sentiment=positive|neutral|negative`. */
    private function applyFilters($query, Request $request): void
    {
        if ($search = trim((string) $request->get('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('content', 'like', "%{$search}%");
            });
        }

        if ($tag = trim((string) $request->get('tag'))) {
            $query->where('tags', 'like', "%{$tag}%");
        }

        $sentiment = strtolower(trim((string) $request->get('sentiment')));
        if (in_array($sentiment, ['positive', 'neutral', 'negative'], true)) {
            $query->whereRaw('LOWER(COALESCE(sentiment, \'\')) = ?', [$sentiment]);
        }
    }

    /** Sorting: default rating desc; `?sort_by=rating|recent|<column>`, `?sort_order=asc|desc`. */
    private function applySorting($query, Request $request): void
    {
        $sortBy = $request->get('sort_by', 'rating');
        $sortOrder = $request->get('sort_order', 'desc');

        if ($sortBy === 'recent') {
            $query->orderBy('created_at', $sortOrder);
        } else {
            $query->orderBy($sortBy, $sortOrder); // 'rating' or any real column
        }
    }

    /** Relasi untuk ForumResource: hanya vote & membership user saat ini yang dimuat. */
    private function forumQuery()
    {
        $userId = Auth::id();

        return Content::where('content_type', 'forum')
            ->with([
                'user.profile',
                'votes' => fn ($query) => $query->where('user_id', $userId),
                'comments.user.profile',
                'comments.votes',
                'members' => fn ($query) => $query->where('user_id', $userId),
            ]);
    }

    /** Simpan konten forum baru. */
    public function store(StoreForumRequest $request): JsonResponse
    {
        $this->authorize('create-forum', Content::class);

        $filename = null;
        $path = null;

        if ($request->hasFile('media')) {
            $file = $request->file('media');

            $maxSize = match ($file->getClientMimeType()) {
                'image/png', 'image/jpg', 'image/jpeg', 'image/gif' => 10000000,
                'video/mp4', 'video/mov', 'video/avi' => 10000000,
                default => 10240000,
            };

            if ($file->getSize() > $maxSize) {
                return response()->json(['error' => 'File size exceeds the limit.'], 400);
            }

            $extension = $file->getClientOriginalExtension();
            $filename = time() . '.' . $extension;

            $folder = Folder::where('user_id', Auth::id())->value('dir');
            if (!$folder) {
                return response()->json(['error' => 'Folder not found.'], 404);
            }

            $path = 'storage/' . $folder . 'forum/';
            $file->move(public_path($path), $filename);
        }

        // Analisis teks post (sentiment + tags).
        $analysis = $this->sentiment->analyze($request->content);
        ['sentiment' => $sentiment, 'tags' => $tags] = $analysis;

        $content = Content::create([
            'id' => uniqid(),
            'title' => $request->title,
            'media' => $path . $filename,
            'content' => $request->content,
            'user_id' => Auth::id(),
            'content_type' => 'forum',
            'categories_id' => Categories::where('name', 'forum')->value('id'),
            'folder_id' => Folder::where('user_id', Auth::id())->value('id'),
            'sentiment' => $sentiment,
            'tags' => $tags,
        ]);

        SentimentLogger::logResult('FORUM', $content->id, $request->content, $analysis, Auth::id());

        return response()->json([
            'message' => 'Forum created successfully',
            'sentiment' => $sentiment,
            'tags' => $tags,
            'data' => new ForumResource($content),
        ], 201);
    }

    /** Tampilkan konten forum by ID. */
    public function show($id)
    {
        $this->authorize('view-forum');

        $forum = $this->forumQuery()
            ->where('id', $id)
            ->notHidden()
            ->first();

        if (!$forum) {
            return response()->json([
                'error' => 'Forum content not found'
            ], 404);
        }

        return response()->json([
            'message' => 'Show forum ('.$forum->title.') successfully',
            'data' => new ForumResource($forum),
        ]);
    }

    /** Update konten forum. */
    public function update(StoreForumRequest $request, $id): JsonResponse
    {
        $this->authorize('edit-forum', Content::class);

        // Ownership check (fix IDOR): hanya penulis / admin. 404 agar tidak
        // membocorkan keberadaan konten milik user lain.
        $forum = Content::where('id', $id)
            ->where('content_type', 'forum')
            ->first();

        if (!$forum || ($forum->user_id !== Auth::id() && !Auth::user()->hasRole('Admin'))) {
            return response()->json(['error' => 'Content Forum not found'], 404);
        }

        $filename = $forum->media;  // pakai file lama jika tidak ada upload baru
        $path = null;

        if ($request->hasFile('media')) {
            $file = $request->file('media');

            $maxSize = match ($file->getClientMimeType()) {
                'image/png', 'image/jpg', 'image/jpeg', 'image/gif' => 5 * 1024 * 1024,
                'video/mp4', 'video/mov', 'video/avi' => 10 * 1024 * 1024,
                default => 10 * 1024 * 1024,
            };

            if ($file->getSize() > $maxSize) {
                return response()->json(['error' => 'File size exceeds the limit.'], 422);
            }

            $extension = $file->getClientOriginalExtension();
            $filename = time() . '.' . $extension;
            $folderPath = Folder::where('user_id', Auth::id())->value('dir') . 'forum';
            $path = $file->storeAs($folderPath, $filename, 'public');

            // Hapus file lama
            if ($forum->media && File::exists(public_path($forum->media))) {
                File::delete(public_path($forum->media));
            }

            $filename = 'storage/' . $path;
        }

        // Re-analisis sentiment & tags saat teks berubah agar tidak stale.
        if ($request->filled('content') && $request->content !== $forum->getOriginal('content')) {
            $analysis = $this->sentiment->analyze($request->content);
            ['sentiment' => $sentiment, 'tags' => $tags] = $analysis;
            $forum->sentiment = $sentiment;
            $forum->tags = $tags;

            SentimentLogger::logResult('FORUM', $forum->id, $request->content, $analysis, Auth::id());
        }

        $forum->update([
            'title' => $request->filled('title') ? $request->title : $forum->title,
            'media' => $filename,
            'content' => $request->filled('content') ? $request->content : $forum->content,
            'sentiment' => $forum->sentiment,
            'tags' => $forum->tags,
        ]);

        return response()->json([
            'message' => 'Forum '.$id.' updated successfully',
            'data' => new ForumResource($forum->fresh()),
        ]);
    }

    /** Hapus konten forum. */
    public function destroy($id)
    {
        // Ownership check (fix IDOR): hanya penulis / admin. 404 agar tidak
        // membocorkan keberadaan konten milik user lain.
        $forum = Content::where('id', $id)
            ->where('content_type', 'forum')
            ->first();

        if (!$forum || ($forum->user_id !== Auth::id() && !Auth::user()->hasRole('Admin'))) {
            return response()->json(['error' => 'Content Forum not found'], 404);
        }

        // Hapus votes, comments, dan comment_votes dalam satu transaksi.
        $forum->deleteWithDependents();

        if ($forum->media && File::exists(public_path($forum->media))) {
            File::delete(public_path($forum->media));
        }

        return response()->json([
            'message' => 'Content Forum and associated data successfully deleted',
        ]);
    }
}
