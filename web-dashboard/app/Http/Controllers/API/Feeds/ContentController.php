<?php

namespace App\Http\Controllers\API\Feeds;

use App\Http\Controllers\Controller;
use App\Http\Resources\FeedsResource;
use App\Http\Requests\StoreFeedsRequest;
use App\Http\Requests\UpdateFeedsRequest;
use App\Models\User;
use App\Models\Likes;
use App\Models\Comments;
use App\Models\Categories;
use App\Models\Content;
use App\Models\Folder;
use App\Services\SentimentAnalyzer;
use App\Services\SentimentLogger;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;

class ContentController extends Controller
{
    public function __construct(protected SentimentAnalyzer $sentiment)
    {
        $this->middleware('auth');
        $this->middleware('permission:view-feeds|create-feeds|edit-feeds|delete-feeds', ['only' => ['index', 'show']]);
        $this->middleware('permission:create-feeds', ['only' => ['store']]);
        $this->middleware('permission:edit-feeds|delete-feeds', ['only' => ['update']]);
        $this->middleware('permission:delete-feeds', ['only' => ['destroy']]);

    }

    public function index(Request $request)
    {
        $this->authorize('view-feeds', Content::class);

        // Konten hidden (moderasi) dikecualikan dari aplikasi.
        $contentQuery = Content::where('content_type', 'feeds')
            ->notHidden()
            ->withRating('feeds')
            ->withCount(['likes', 'comments as comments_count'])
            ->with([
                'user.profile',
                // liked_by_user hanya butuh like milik user saat ini.
                'likes' => fn ($query) => $query->where('user_id', Auth::id()),
                'comments.user.profile',
                'comments.votes',
            ]);

        $this->applyFilters($contentQuery, $request);
        $this->applySorting($contentQuery, $request);

        $feeds = $contentQuery->paginate(10);

        return FeedsResource::collection($feeds);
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
            // Disimpan lowercase oleh sentiment_predict.py; tetap case-insensitive.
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
            $query->orderBy($sortBy, $sortOrder);
        }
    }
    
    /** POST data Feeds */
    public function store(StoreFeedsRequest $request): JsonResponse
    {
        // id ada = update feed yang sudah ada.
        if ($request->has('id')) {
            $existingFeed = Content::find($request->id);
            if ($existingFeed) {
                return $this->update($request, $request->id);
            }
        }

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

            $path = 'storage/' . $folder . 'feeds/';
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
            'content_type' => 'feeds',
            'categories_id' => Categories::where('name', 'feeds')->value('id'),
            'folder_id' => Folder::where('user_id', Auth::id())->value('id'),
            'sentiment' => $sentiment,
            'tags' => $tags,
        ]);

        SentimentLogger::logResult('FEED', $content->id, $request->content, $analysis, Auth::id());

        return response()->json([
            'message' => 'Feeds created successfully',
            'sentiment' => $sentiment,
            'tags' => $tags,
            'data' => new FeedsResource($content),
        ], 201);
    }


    /** Tampilkan satu feed. */
    public function show($id)
    {
        $content = Content::where('id', $id)
        ->where('content_type', 'feeds')
        ->notHidden()
        ->first();

        if (!$content) {
            return response()->json([
                'error' => 'Content not found or not a feeds'
            ], 404);
        }

        return new FeedsResource($content);
    }

    /** UPDATE data Feeds */
    public function update(Request $request, $id): JsonResponse
    {
        $feeds = Content::where('id', $id)
            ->where('content_type', 'feeds')
            ->first();

        // Ownership check (fix IDOR): hanya penulis / admin yang boleh edit.
        if (!$feeds || ($feeds->user_id !== Auth::id() && !Auth::user()->hasRole('Admin'))) {
            return response()->json(['error' => 'Content not found'], 404);
        }

        $filename = $feeds->media;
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
            $folderPath = Folder::where('user_id', Auth::id())->value('dir') . 'feeds';
            $path = $file->storeAs($folderPath, $filename, 'public');

            if ($feeds->media && File::exists(public_path($feeds->media))) {
                File::delete(public_path($feeds->media));
            }

            $filename = 'storage/' . $path;
        }

        // Re-analisis sentiment & tags saat teks berubah agar tidak stale.
        $updateData = [
            'title' => $request->filled('title') ? $request->title : $feeds->title,
            'media' => $filename,
            'content' => $request->filled('content') ? $request->content : $feeds->content,
        ];

        if ($request->filled('content') && $request->content !== $feeds->getOriginal('content')) {
            $analysis = $this->sentiment->analyze($request->content);
            ['sentiment' => $sentiment, 'tags' => $tags] = $analysis;
            $updateData['sentiment'] = $sentiment;
            $updateData['tags'] = $tags;

            SentimentLogger::logResult('FEED', $feeds->id, $request->content, $analysis, Auth::id());
        }

        $feeds->update($updateData);

        return response()->json([
            'message' => 'Content updated successfully',
            'content' => new FeedsResource($feeds->fresh())
        ]);
    }

    /** DELETE data Feeds */
    public function destroy($id): JsonResponse
    {
        // Ownership check (fix IDOR): hanya penulis / admin. 404 agar tidak
        // membocorkan keberadaan konten milik user lain.
        $feeds = Content::where('id', $id)
            ->where('content_type', 'feeds')
            ->first();

        if (!$feeds || ($feeds->user_id !== Auth::id() && !Auth::user()->hasRole('Admin'))) {
            return response()->json(['error' => 'Content not found'], 404);
        }

        // Hapus likes, comments, dan comment_votes dalam satu transaksi.
        $feeds->deleteWithDependents();

        if ($feeds->media && File::exists(public_path($feeds->media))) {
            File::delete(public_path($feeds->media));
        }

        return response()->json([
            'message' => 'Content and associated data deleted successfully',
        ]);
    }
}
