<?php

namespace App\Http\Controllers\Feeds;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFeedsRequest;
use App\Http\Requests\UpdateFeedsRequest;
use App\Models\AdminLog;
use App\Models\User;
use App\Models\Categories;
use App\Models\Content;
use App\Models\Folder;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;

class FeedsController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:view-feeds|create-feeds|edit-feeds|delete-feeds', ['only' => ['index', 'show']]);
        $this->middleware('permission:create-feeds', ['only' => ['store']]);
        $this->middleware('permission:edit-feeds|delete-feeds', ['only' => ['update']]);
        $this->middleware('permission:delete-feeds', ['only' => ['destroy']]);

    }

    /** List feeds (tabel admin). */
    public function index(Request $request): View
    {
        $query = Content::latest()
            ->where('content_type', 'feeds');

        // Search by judul / isi / nama penulis
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
            });
        }

        return view('feeds.table_feeds', [
            'feeds' => $query->paginate(10)->withQueryString(),
            'users' => User::all(),
            'search' => $search,
        ]);
    }

    /** POST data Feeds */
    public function store(StoreFeedsRequest $request): RedirectResponse
    {
        $filename = NULL;
        $folder = NULL;
        
        if($request->has('media')){
            $file = $request->file('media');
            
            $maxSize = match ($file->getClientMimeType()) {
                'image/png', 'image/jpg', 'image/jpeg', 'image/gif' => 10000000, // 5MB for images
                'video/mp4', 'video/mov', 'video/avi' => 10000000, // 10MB for videos
                default => 10240000, // Default to 10MB
            };
            
            
            if ($file->getSize() > $maxSize) {
                return back()->withErrors(['media' => 'File size exceeds the limit.']);
            }
            $extension = $file->getClientOriginalExtension();
            
            $filename = time() . '.'.$extension;
            
            $path = 'storage/' . Folder::where('user_id', Auth::id())->value('dir'). 'feeds/';
            $file->move($path, $filename);
            
        }

        // dd($file->getSize());
        $content = Content::create([            'id' => uniqid(),
            'title' => $request->title,
            'media' => $path.$filename,
            'content' => $request->content,
            'user_id' => Auth::id(),
            'content_type' => 'feeds',
            'categories_id' => Categories::where('name', 'feeds')->value('id'),
            'folder_id' => Folder::where('user_id', Auth::id())->value('id'),
        ]);

        AdminLog::record('feeds.create', 'Content', $content->id, "Tambah konten feeds \"{$content->title}\" via panel admin");

        return redirect()->route('feeds.index')->with('success', 'Content created successfully');
    }

    /** Detail satu feed beserta likes & komentar. */
    public function show($id)
    {
        $content = Content::findOrFail($id);
        $users = User::all();
        $feed = Content::where('id', $id)->first();

        $likesCount = \App\Models\Likes::where('content_id', $id)->count();
        $userLike = \App\Models\Likes::where('content_id', $id)
                                     ->first();

        $comments = \App\Models\Comments::where('content_id', $id)
                                        ->latest()
                                        ->get();

        return view('content.show', compact('content', 'users', 'feed', 'likesCount', 'userLike', 'comments'));
    }

    /** UPDATE data Feeds */
    public function update(UpdateFeedsRequest $request, $id): RedirectResponse
    {
        $feeds = Content::find($id);
        if($request->has('media')){
            
            $file = $request->file('media');
            
            $maxSize = match ($file->getClientMimeType()) {
                'image/png', 'image/jpg', 'image/jpeg', 'image/gif' => 10000000, // 5MB for images
                'video/mp4', 'video/mov', 'video/avi' => 10000000, // 10MB for videos
                default => 10240000, // Default to 10MB
            };
            
            
            if ($file->getSize() > $maxSize) {
                return back()->withErrors(['media' => 'File size exceeds the limit.']);
            }
            $extension = $file->getClientOriginalExtension();
            
            $filename = time() . '.'.$extension;
            
            $path = 'storage/' . Folder::where('user_id', Auth::user()->id)->value('dir'). 'feeds/';
            $file->move($path, $filename);

            if(File::exists($feeds->image)){
                File::delete($feeds->image);
            }
        }
        $feeds->update([
            'title' => $request->title,
            'media' => $path.$filename,
            'content' => $request->content,
        ]);
        AdminLog::record('feeds.update', 'Content', $feeds->id, "Perbarui konten feeds \"{$feeds->title}\" via panel admin");

        return redirect()->route('feeds.index')->with('success', 'Content updated successfully');
    }

    /** DELETE data Feeds */
    public function destroy($id): RedirectResponse
    {
        $feeds = Content::find($id);
        if(File::exists($feeds->image)){
            File::delete($feeds->image);
        }
        $feeds->delete();

        AdminLog::record('feeds.delete', 'Content', $feeds->id, "Hapus konten feeds \"{$feeds->title}\" via panel admin");

        return redirect()->route('feeds.index')->with('success', 'Content deleted successfully');
    }
}
