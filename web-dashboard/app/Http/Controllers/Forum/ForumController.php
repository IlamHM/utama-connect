<?php

namespace App\Http\Controllers\Forum;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreForumRequest;
use App\Http\Requests\UpdateForumRequest;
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

class ForumController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:view-forum|create-forum|edit-forum|delete-forum', ['only' => ['index', 'show']]);
        $this->middleware('permission:create-forum', ['only' => ['store']]);
        $this->middleware('permission:edit-forum', ['only' => ['update']]);
        $this->middleware('permission:delete-forum', ['only' => ['destroy']]);
    }

    /** Tabel data forum. */
    public function index(Request $request): View
    {
        $query = Content::latest()
            ->where('content_type', 'forum');

        // Search by judul / isi / nama penulis
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
            });
        }

        return view('forum.table_forum', [
            'forums' => $query->paginate(10)->withQueryString(),
            'users' => User::all(),
            'search' => $search,
        ]);
    }


    public function store(StoreForumRequest $request): RedirectResponse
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
            
            $path = 'storage/' . Folder::where('user_id', Auth::user()->id)->value('dir'). 'forum/';
            $file->move($path, $filename);
            
        }

        // dd($file->getSize());
        $content = Content::create([
            'id' => uniqid(),
            'title' => $request->title,
            'media' => $path.$filename,
            'content' => $request->content,
            'user_id' => Auth::user()->id,
            'content_type' => 'forum',
            'categories_id' => Categories::where('name', 'forum')->value('id'),
            'folder_id' => Folder::where('user_id', Auth::user()->id)->value('id'),
        ]);

        AdminLog::record('forum.create', 'Content', $content->id, "Tambah konten forum \"{$content->title}\" via panel admin");

        return redirect()->route('forum.index')->with('success', 'Content created successfully');
    }


    /** Detail post forum beserta votes & komentar. */
    public function show($id): view
    {
        $content = Content::findOrFail($id);
        $users = User::all();
        $forum = Content::where('id', $id)->first();

        $votesCount = \App\Models\Votes::where('content_id', $id)->count();

        $comments = \App\Models\Comments::where('content_id', $id)
                                        ->with('user')
                                        ->latest()
                                        ->get();

        return view('forum.show', compact('content', 'users', 'forum', 'votesCount', 'comments'));
    }

    public function update(UpdateForumRequest $request, $id): RedirectResponse
    {
        $forum = Content::find($id);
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
            
            $path = 'storage/' . Folder::where('user_id', Auth::user()->id)->value('dir'). 'forum/';
            $file->move($path, $filename);

            if(File::exists($forum->image)){
                File::delete($forum->image);
            }
        }
        $forum->update([
            'title' => $request->title,
            'media' => $path.$filename,
            'content' => $request->content,
        ]);

        AdminLog::record('forum.update', 'Content', $forum->id, "Perbarui konten forum \"{$forum->title}\" via panel admin");

        return redirect()->route('forum.index')->with('success', 'Content updated successfully');
    }

    public function destroy($id): RedirectResponse
    {
        $forum = Content::find($id);
        if(File::exists($forum->image)){
            File::delete($forum->image);
        }
        $forum->delete();

        AdminLog::record('forum.delete', 'Content', $forum->id, "Hapus konten forum \"{$forum->title}\" via panel admin");

        return redirect()->route('forum.index')->with('success', 'Content deleted successfully');
    }
}
