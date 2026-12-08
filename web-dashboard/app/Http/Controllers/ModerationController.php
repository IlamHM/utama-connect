<?php

namespace App\Http\Controllers;

use App\Models\AdminLog;
use App\Models\Content;
use App\Models\UserNotification;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Moderasi berbasis sentiment (G20) - antrian review untuk admin.
 *
 * Human-in-the-loop: model ML hanya *menampilkan* kandidat konten negatif
 * (negatif != toxic), keputusan akhir tetap di tangan admin.
 */
class ModerationController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:delete-feeds|delete-forum', ['only' => ['index', 'hide', 'restore', 'markReviewed', 'destroy']]);
    }

    /** Antrian review: konten sentiment negatif, terbaru dulu. */
    public function index(Request $request): View
    {
        $query = Content::negativeSentiment()
            ->with('user')
            ->latest();

        // Filter by content type (feeds / forum / all)
        if ($request->filled('type') && in_array($request->type, ['feeds', 'forum'])) {
            $query->where('content_type', $request->type);
        }

        // Filter by moderation status
        if ($request->filled('status') && in_array($request->status, ['none', 'reviewed', 'hidden'])) {
            $query->where(function ($q) use ($request) {
                if ($request->status === 'none') {
                    $q->whereNull('moderation_status')->orWhere('moderation_status', 'none');
                } else {
                    $q->where('moderation_status', $request->status);
                }
            });
        }

        $contents = $query->paginate(15)->withQueryString();

        return view('moderation.index', [
            'contents' => $contents,
            'filters'  => [
                'type'   => $request->get('type', ''),
                'status' => $request->get('status', ''),
            ],
            'stats' => [
                'pending' => Content::negativeSentiment()
                    ->where(function ($q) {
                        $q->whereNull('moderation_status')->orWhere('moderation_status', 'none');
                    })->count(),
                'hidden'  => Content::where('moderation_status', 'hidden')->count(),
                'total'   => Content::negativeSentiment()->count(),
            ],
        ]);
    }

    /** Sembunyikan konten dari aplikasi (tetap terlihat di antrian admin). */
    public function hide(Request $request, Content $content): RedirectResponse
    {
        $content->moderation_status = 'hidden';
        $content->save();

        $this->notifyAuthor($content, 'hidden');
        AdminLog::record('moderation.hide', 'Content', $content->id, "Sembunyikan konten \"{$content->title}\" dari aplikasi");

        return redirect()
            ->route('moderation.index', $request->only(['type', 'status']))
            ->with('status', "Konten \"{$content->title}\" disembunyikan dari aplikasi.");
    }

    /** Kembalikan konten yang disembunyikan. */
    public function restore(Request $request, Content $content): RedirectResponse
    {
        $content->moderation_status = 'none';
        $content->save();

        $this->notifyAuthor($content, 'restored');
        AdminLog::record('moderation.restore', 'Content', $content->id, "Kembalikan konten \"{$content->title}\" ke aplikasi");

        return redirect()
            ->route('moderation.index', $request->only(['type', 'status']))
            ->with('status', "Konten \"{$content->title}\" dikembalikan ke aplikasi.");
    }

    /** Tandai sudah ditinjau (konten boleh tetap tampil, mis. kritik sah). */
    public function markReviewed(Request $request, Content $content): RedirectResponse
    {
        $content->moderation_status = 'reviewed';
        $content->save();

        AdminLog::record('moderation.reviewed', 'Content', $content->id, "Tandai konten \"{$content->title}\" sudah ditinjau");

        return redirect()
            ->route('moderation.index', $request->only(['type', 'status']))
            ->with('status', "Konten \"{$content->title}\" ditandai sudah ditinjau.");
    }

    /** Hapus permanen konten beserta dependennya. */
    public function destroy(Request $request, Content $content): RedirectResponse
    {
        $title = $content->title;

        $this->notifyAuthor($content, 'deleted');
        $content->deleteWithDependents();
        AdminLog::record('moderation.delete', 'Content', $content->id, "Hapus permanen konten \"{$title}\" dari antrian moderasi");

        if ($content->media && \Illuminate\Support\Facades\File::exists(public_path($content->media))) {
            \Illuminate\Support\Facades\File::delete(public_path($content->media));
        }

        return redirect()
            ->route('moderation.index', $request->only(['type', 'status']))
            ->with('status', "Konten \"{$title}\" dihapus permanen.");
    }

    /** Beri tahu penulis bahwa kontennya ditindak. */
    private function notifyAuthor(Content $content, string $action): void
    {
        try {
            UserNotification::create([
                'user_id'      => $content->user_id,
                'actor_id'     => auth()->id(),
                'content_id'   => $content->id,
                'content_type' => $content->content_type,
                'type'         => 'moderation',
                'message'      => match ($action) {
                    'hidden'   => "Konten Anda \"{$content->title}\" disembunyikan oleh admin karena melanggar aturan komunitas.",
                    'restored' => "Konten Anda \"{$content->title}\" telah dikembalikan oleh admin.",
                    'deleted'  => "Konten Anda \"{$content->title}\" dihapus oleh admin karena melanggar aturan komunitas.",
                    default    => "Konten Anda \"{$content->title}\" ditinjau oleh admin.",
                },
                'data' => [
                    'action'    => $action,
                    'sentiment' => $content->sentiment,
                ],
            ]);
        } catch (\Throwable $e) {
            // Moderasi tidak boleh gagal hanya karena notifikasi gagal dibuat.
            \Illuminate\Support\Facades\Log::warning('Moderation notification failed: ' . $e->getMessage());
        }
    }
}
