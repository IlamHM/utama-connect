<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Content;
use App\Models\Comments;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        // ===== Content metrics =====
        $totalFeeds  = Content::where('content_type', 'feeds')->count();
        $totalForums = Content::where('content_type', 'forum')->count();

        // Konten yang sudah punya tags hasil NLP
        $totalSentimentTags = Content::whereNotNull('tags')
            ->where('tags', '!=', '')
            ->count();

        // ===== Sentiment analysis =====
        // sentiment_predict.py menyimpan lowercase; LOWER() jaga-jaga variasi kapitalisasi.
        $sentimentCounts = Content::whereNotNull('sentiment')
            ->select(DB::raw('LOWER(sentiment) as sentiment'), DB::raw('COUNT(*) as total'))
            ->groupBy(DB::raw('LOWER(sentiment)'))
            ->pluck('total', 'sentiment');

        $sentimentPositive = (int) ($sentimentCounts['positive'] ?? 0);
        $sentimentNeutral  = (int) ($sentimentCounts['neutral'] ?? 0);
        $sentimentNegative = (int) ($sentimentCounts['negative'] ?? 0);

        // ===== User activity =====
        $totalUsers = User::count();

        // Belum ada kolom last_login/is_active; proxy: user unik yang pernah buat konten.
        $activeUsers = Content::distinct('user_id')->count('user_id');

        // "Users Logged In": user dengan session aktif (driver database); fallback 0.
        $loggedInUsers = 0;
        try {
            if (DB::getSchemaBuilder()->hasTable('sessions')) {
                $loggedInUsers = DB::table('sessions')
                    ->whereNotNull('user_id')
                    ->distinct('user_id')
                    ->count('user_id');
            }
        } catch (\Throwable $e) {
            $loggedInUsers = 0;
        }

        // ===== Trend: konten & sentimen per hari (30 hari terakhir) =====
        // Satu query GROUP BY DATE + pivot di PHP: cukup cepat untuk skala skripsi
        // dan lebih mudah dibaca daripada pivot SQL murni.
        $trend = [];
        try {
            $rows = DB::table('content')
                ->where('created_at', '>=', now()->subDays(30)->startOfDay())
                ->select(
                    DB::raw('DATE(created_at) as day'),
                    DB::raw('LOWER(COALESCE(sentiment, \'\')) as sentiment'),
                    DB::raw('COUNT(*) as total')
                )
                ->groupBy('day', 'sentiment')
                ->get();

            foreach ($rows as $row) {
                $day = $row->day instanceof \DateTimeInterface ? $row->day->format('Y-m-d') : (string) $row->day;
                $trend[$day] ??= ['positive' => 0, 'neutral' => 0, 'negative' => 0];
                if (in_array($row->sentiment, ['positive', 'neutral', 'negative'], true)) {
                    $trend[$day][$row->sentiment] = (int) $row->total;
                }
            }
            ksort($trend);
        } catch (\Throwable $e) {
            $trend = [];
        }

        // ===== Top tags (hasil NLP spaCy) =====
        // Kolom `tags` berisi CSV string; pecah & hitung frekuensi di PHP.
        $topTags = [];
        try {
            Content::whereNotNull('tags')
                ->where('tags', '!=', '')
                ->pluck('tags')
                ->each(function ($tagString) use (&$topTags) {
                    foreach (explode(',', $tagString) as $tag) {
                        $tag = strtolower(trim($tag));
                        if ($tag !== '' && mb_strlen($tag) > 2) {
                            $topTags[$tag] = ($topTags[$tag] ?? 0) + 1;
                        }
                    }
                });
            arsort($topTags);
            $topTags = array_slice($topTags, 0, 10, true);
        } catch (\Throwable $e) {
            $topTags = [];
        }

        // ===== Tabel: konten terbaru =====
        $recentContents = Content::with('user')
            ->latest()
            ->take(8)
            ->get();

        // ===== Tabel: komentar negatif terbaru (pintasan moderasi) =====
        $negativeComments = Comments::with(['user', 'content'])
            ->where(DB::raw('LOWER(COALESCE(sentiment, \'\'))'), 'negative')
            ->latest()
            ->take(5)
            ->get();

        return view('home', compact(
            'totalFeeds',
            'totalForums',
            'totalSentimentTags',
            'sentimentPositive',
            'sentimentNeutral',
            'sentimentNegative',
            'totalUsers',
            'activeUsers',
            'loggedInUsers',
            'trend',
            'topTags',
            'recentContents',
            'negativeComments'
        ));
    }
}
