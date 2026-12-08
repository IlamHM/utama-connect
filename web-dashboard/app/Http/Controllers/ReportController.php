<?php

namespace App\Http\Controllers;

use App\Models\Comments;
use App\Models\Content;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Ekspor laporan CSV (G22) via streamDownload, tanpa paket Excel.
 * Laporan: users, contents, stats (sentiment per tipe + status moderasi).
 */
class ReportController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role:Admin');
    }

    public function users(Request $request): StreamedResponse
    {
        return $this->csv("laporan-users-" . now()->format('Ymd-His') . '.csv', function () {
            yield ['ID', 'Username', 'Nama', 'Email', 'Role', 'Status Akun', 'Disetujui Oleh', 'Dibuat'];

            // lazy(): stream per chunk, tidak memuat semua baris ke memori.
            foreach (User::with('roles', 'approvedBy')->orderBy('id')->lazy(500) as $u) {
                yield [
                    $u->id,
                    $u->username,
                    $u->name,
                    $u->email,
                    $u->roles->pluck('name')->implode(', '),
                    $u->account_status,
                    $u->approvedBy?->name ?? '-',
                    $u->created_at?->format('Y-m-d H:i:s'),
                ];
            }
        });
    }

    public function contents(Request $request): StreamedResponse
    {
        return $this->csv("laporan-konten-" . now()->format('Ymd-His') . '.csv', function () {
            yield ['ID', 'Tipe', 'Judul', 'Penulis', 'Sentiment', 'Status Moderasi', 'Jumlah Komentar', 'Jumlah Like', 'Jumlah Vote', 'Dibuat'];

            foreach (Content::with('user')
                ->withCount(['comments', 'likes', 'votes'])
                ->orderBy('created_at')
                ->lazy(500) as $c) {
                yield [
                    $c->id,
                    $c->content_type,
                    $c->title,
                    $c->user?->name ?? '-',
                    $c->sentiment ?? '-',
                    $c->moderation_status ?? 'none',
                    $c->comments_count,
                    $c->likes_count,
                    $c->votes_count,
                    $c->created_at?->format('Y-m-d H:i:s'),
                ];
            }
        });
    }

    public function stats(Request $request): StreamedResponse
    {
        return $this->csv("laporan-statistik-sentiment-" . now()->format('Ymd-His') . '.csv', function () {
            yield ['Kategori', 'Subkategori', 'Nilai'];

            // Distribusi sentiment per tipe konten
            $rows = Content::select('content_type', DB::raw("LOWER(COALESCE(sentiment, 'tidak-teranalisis')) as sentiment"), DB::raw('COUNT(*) as total'))
                ->groupBy('content_type', 'sentiment')
                ->orderBy('content_type')
                ->get();
            foreach ($rows as $r) {
                yield ['Sentiment per tipe', "{$r->content_type} / {$r->sentiment}", $r->total];
            }

            // Distribusi status moderasi
            $rows = Content::select('content_type', DB::raw("COALESCE(moderation_status, 'none') as mstatus"), DB::raw('COUNT(*) as total'))
                ->groupBy('content_type', 'mstatus')
                ->orderBy('content_type')
                ->get();
            foreach ($rows as $r) {
                yield ['Moderasi per tipe', "{$r->content_type} / {$r->mstatus}", $r->total];
            }

            // Metrik ringkas
            yield ['Total', 'Users', User::count()];
            yield ['Total', 'Konten', Content::count()];
            yield ['Total', 'Komentar', Comments::count()];
            yield ['Total', 'Konten hidden', Content::where('moderation_status', 'hidden')->count()];
        });
    }

    /** Stream CSV dengan BOM UTF-8 agar non-ASCII tampil benar di Excel. */
    private function csv(string $filename, callable $rowsGenerator): StreamedResponse
    {
        $response = response()->streamDownload(function () use ($rowsGenerator) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM

            foreach ($rowsGenerator() as $row) {
                fputcsv($out, $row);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);

        return $response;
    }
}
