<?php

namespace App\Http\Controllers\Forum;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCommentRequest;
use App\Models\Comments;
use App\Models\Content;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CommentController extends Controller
{
    public function __construct()
     {
        $this->middleware('auth');
        $this->middleware('permission: create-comments-feeds|view-comments-feeds|edit-comments-feeds|delete-comments-feeds', ['only', 'index']);
        $this->middleware('permission: create-comments-feeds', ['only', 'store']);
        $this->middleware('permission: edit-comments-feeds', ['only', 'update']);
        $this->middleware('permission: delete-comments-feeds', ['only', 'destroy']);
     }

     public function index($id): View
     {
         $comments = Comments::whereHas('content', function ($query) {
            $query->where('content_type', 'forum');
         })->get();
         // return dd($comments);
         return view('forum.table_comment',[
            'comments' => $comments,
            'user' => User::all(),
            'content' => Content::find($id),
         ]);
     }

     public function store(StoreCommentRequest $request, Comments $comment): RedirectResponse
     {
         Comments::create([
            'user_id' => Auth::user()->id,
            'content_id' => $request->content_id,
            'comment' => $request->comment,
         ]);

         return redirect()->back()->with('success', 'Comment created successfully');
     }

     public function update(StoreCommentRequest $request, $id): RedirectResponse
     {
         $comments = Comments::find($id);
         $comments->update($request->all());
         return redirect()->back()->with('success', 'Comment updated successfully');
     }

     public function destroy($id): RedirectResponse
     {
      $comment = Comments::find($id);
      $comment->delete();

      return redirect()->back()->with('success', 'Comment deleted successfully');
     }
}