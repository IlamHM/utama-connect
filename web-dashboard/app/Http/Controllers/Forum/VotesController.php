<?php

namespace App\Http\Controllers\Forum;

use App\Http\Controllers\Controller;
use App\Models\Votes;
use App\Models\User;
use App\Models\Content;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;

class VotesController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index():view
    {
        
    }

    public function store(Request $request):RedirectResponse
    {
        $votes = Votes::create([
            'id' => uniqid(),
            'content_id' => $request->content_id,
            'user_id' => Auth::user()->id,
            'vote' => $request->vote,
        ]);

        return redirect()->route('forum.index')->with('success', 'successfully adding vote');
    }

    public function update(Request $request, $id):RedirectResponse
    {
        $votes = Votes::find($id);

        $votes->update($request->all());

        return redirect()->route('forum.index')->with('success', 'successfully update vote');
    }

    public function destroy($id):RedirectResponse
    {
        $votes = Votes::find($id);

        $votes->delete();

        return redirect()->route('forum.index')->with('success', 'successfully delete vote');
    }
}
