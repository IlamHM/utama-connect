<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Users\FriendsController;
use App\Http\Controllers\Users\ProfileController;
use App\Http\Controllers\Users\UsersController;
use App\Http\Controllers\Feeds\FeedsController;
use App\Http\Controllers\Feeds\LikesController;
use App\Http\Controllers\Feeds\CommentController as FeedsCommentController;
use App\Http\Controllers\Forum\ForumController;
use App\Http\Controllers\Forum\VotesController;
use App\Http\Controllers\Forum\CommentController as ForumCommentController;
use App\Http\Controllers\ModerationController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\ReportController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

// Route::get('/', function () {
//     return view('welcome');
// });

Auth::routes();

Route::get('/', [App\Http\Controllers\HomeController::class, 'index'])->name('home');

// User management: approve / suspend akun (Admin only, gate di controller)
Route::patch('users/{user}/approve', [UsersController::class, 'approve'])->name('users.approve');
Route::patch('users/{user}/suspend', [UsersController::class, 'suspend'])->name('users.suspend');

// Moderasi berbasis sentiment (Admin): hanya aksi dengan metode mutasi dan
// token CSRF yang dapat mengubah status atau menghapus konten.
Route::get('moderation', [ModerationController::class, 'index'])->name('moderation.index');
Route::patch('moderation/{content}/hide', [ModerationController::class, 'hide'])->name('moderation.hide');
Route::patch('moderation/{content}/restore', [ModerationController::class, 'restore'])->name('moderation.restore');
Route::patch('moderation/{content}/reviewed', [ModerationController::class, 'markReviewed'])->name('moderation.reviewed');
Route::delete('moderation/{content}/delete', [ModerationController::class, 'destroy'])->name('moderation.destroy');

// Audit log tindakan admin (G21) - Admin only.
Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

// Ekspor laporan CSV (G22) - Admin only.
Route::get('reports/users', [ReportController::class, 'users'])->name('reports.users');
Route::get('reports/contents', [ReportController::class, 'contents'])->name('reports.contents');
Route::get('reports/stats', [ReportController::class, 'stats'])->name('reports.stats');

Route::resources([
    'users' => UsersController::class,
    'users.profile' => ProfileController::class,
    'friends' => FriendsController::class,
    'feeds' => FeedsController::class,
    'feeds.likes' => LikesController::class,
    'feeds.comments' => FeedsCommentController::class,
    'forum' => ForumController::class,
    'forum.votes' => VotesController::class,
    'forum.comments' => ForumCommentController::class,
]);