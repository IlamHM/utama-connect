<?php

namespace App\Http\Controllers\Feeds;

use App\Http\Controllers\Controller;
use App\Http\Request\StoreCommentRequest;
use App\Http\Request\UpdateCommentRequest;
use App\Models\Comments;
use App\Models\Content;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;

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

     public function index($id): view
     {
         $comments = Comments::whereHas('content', function ($query) {
            $query->where('content_type', 'feeds');
         })->get();
         // return dd($comments);
         return view('feeds.table_comment',[
            'comments' => $comments,
            'user' => User::all(),
            'content' => Content::where('id', $id),
         ]);
     }

     public function store(StoreCommentRequest $request, Comments $comment)
     {
         Comments::create([
            'user_id' => Auth::user()->id,
            'content_id' => $request->content_id,
            'comment' => $request->comment,
         ]);

         return redirect()->route('feeds.comment.index')->with('success', 'Comment created successfully');
     }

     public function update(StoreCommentRequest $request, $id)
     {
         $comments = Comments::find($id);
         $comments->update($request->all());
         return redirect()->route('feeds.comment.index')->with('success', 'Comment updated successfully');
     }

     public function destroy($id)
     {
      $comment = Comments::find($id);
      $comment->delete();

      return redirect()->back()->with('success', 'Comment deleted successfully');
     }
}
