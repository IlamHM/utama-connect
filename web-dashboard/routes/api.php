<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\User\Auth\LoginController;
use App\Http\Controllers\API\User\Auth\RegisterController;
use App\Http\Controllers\API\Forum\ContentController as ForumController;
use App\Http\Controllers\API\Forum\VotesController;
use App\Http\Controllers\API\Forum\CommentController as ForumCommentController;
use App\Http\Controllers\API\Forum\CommentVotesController;
use App\Http\Controllers\API\Forum\CommunityController;
use App\Http\Controllers\API\User\ProfileController;
use App\Http\Controllers\API\User\NotificationController;
use App\Http\Controllers\API\Feeds\ContentController as FeedsController;
use App\Http\Controllers\API\Feeds\LikesController;
use App\Http\Controllers\API\Feeds\CommentController as FeedsCommentController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/


Route::post('login', [LoginController::class, 'login'])->middleware('throttle:5,1');
Route::middleware(['guest', 'throttle:10,1'])->post('register', [RegisterController::class, 'store']);

Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
    Route::post('logout', [LoginController::class, 'logout']);
    
    Route::get('feeds', [FeedsController::class, 'index']);
    Route::post('feeds', [FeedsController::class, 'store']);
    Route::get('feeds/{id}', [FeedsController::class, 'show']);
    Route::put('feeds/{id}', [FeedsController::class, 'update']);
    Route::delete('feeds/{id}', [FeedsController::class, 'destroy']);
    
    Route::post('feeds/{feed}/comments', [FeedsCommentController::class, 'store']); // Create or Update
    Route::get('feeds/{feed}/comments', [FeedsCommentController::class, 'index']);
    Route::get('feeds/{feed}/comments/{comment}', [FeedsCommentController::class, 'show']);
    Route::delete('feeds/{feed}/comments/{comment}', [FeedsCommentController::class, 'destroy']);

    // For LikesController (only store and delete actions)
    Route::post('feeds/{feed}/like', [LikesController::class, 'store']);
    Route::delete('feeds/{feed}/like/{like}', [LikesController::class, 'destroy']);

    // For ForumController (store, update, and delete actions)
    Route::get('forum', [ForumController::class, 'index']);
    Route::post('forum', [ForumController::class, 'store']);
    Route::get('forum/{forum}', [ForumController::class, 'show']);
    Route::put('forum/{forum}', [ForumController::class, 'update']);
    Route::delete('forum/{forum}', [ForumController::class, 'destroy']);

    // For ForumCommentController (same as comment for feeds, store, update, delete)
    Route::post('forum/{forum}/comment', [ForumCommentController::class, 'store']);
    Route::put('forum/{forum}/comment/{comment}', [ForumCommentController::class, 'update']);
    Route::delete('forum/{forum}/comment/{comment}', [ForumCommentController::class, 'destroy']);

    // Up/down vote a single forum reply (comment)
    Route::post('forum/{forum}/comment/{comment}/vote', [CommentVotesController::class, 'store']);

    // Votes for forum: allow creating/updating/deleting votes
    Route::post('forum/{forum}/vote', [VotesController::class, 'store']);

    // Profile API
    Route::get('user/profile', [ProfileController::class, 'me']);
    Route::put('user/profile', [ProfileController::class, 'update']);
    Route::get('user/profile/posts', [ProfileController::class, 'posts']);
    Route::delete('user/posts/{post}', [ProfileController::class, 'destroyPost']);
    Route::get('user/{id}', [ProfileController::class, 'show']);
    Route::post('user/{id}/follow', [ProfileController::class, 'follow']);
    Route::delete('user/{id}/follow', [ProfileController::class, 'unfollow']);
    Route::get('user/{id}/follow', [ProfileController::class, 'followStatus']);
    Route::get('user/notifications', [NotificationController::class, 'index']);
    Route::put('user/notifications/{id}/read', [NotificationController::class, 'markAsRead']);

    // For community membership
    Route::post('forum/{forum}/join', [CommunityController::class, 'join']);
    Route::delete('forum/{forum}/join', [CommunityController::class, 'leave']);
    Route::put('forum/{forum}/vote/{vote}', [VotesController::class, 'update']);
    Route::delete('forum/{forum}/vote/{vote}', [VotesController::class, 'destroy']);
});

Route::fallback(function () {
    return response()->json(['error' => 'Route not found'], 404);
});