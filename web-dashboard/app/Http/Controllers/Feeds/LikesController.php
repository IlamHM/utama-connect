<?php

namespace App\Http\Controllers\Feeds;

use App\Http\Controllers\Controller;
use App\Models\Likes;
use App\Models\User;
use App\Models\Content;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;

class LikesController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index():view
    {
        
    }

    public function store(Request $request): RedirectResponse
    {
        $likes = Likes::create([
            'id' => uniqid(),
            'content_id' => $request->content_id,
            'user_id' => Auth::user()->id,
        ]);

        return redirect()->route('feeds.show', $request->content_id)->with('success', 'Successfully Liked');
    }

    public function destroy($feedId, $id): RedirectResponse
    {
        $likes = Likes::find($id);
        if ($likes) {
            $likes->delete();
        }
        
        return redirect()->route('feeds.show', $feedId)->with('success', 'Successfully Unliked');
    }
}
