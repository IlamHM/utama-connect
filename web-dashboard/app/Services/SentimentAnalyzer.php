<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Wraps the Python sentiment model (sentiment/sentiment_predict.py).
 * Centralised (dipakai posts & comments) — sebelumnya copy-paste di controllers.
 */
class SentimentAnalyzer
{
    /** @return array{sentiment: ?string, tags: ?string} */
    public function analyze(?string $text): array
    {
        $empty = ['sentiment' => null, 'tags' => null];

        $clean = trim((string) $text);
        if ($clean === '') {
            return $empty;
        }

        // Cache: Python spawns interpreter per call; teks duplikat sangat umum di comments.
        $cacheKey = 'sentiment:' . sha1(mb_strtolower($clean));

        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        try {

            // Measure Python processing time for the audit log.
            $startMs = microtime(true);
            $arg = escapeshellarg(str_replace(["\n", "\r"], ' ', $clean));
            $script = escapeshellarg(base_path('sentiment/sentiment_predict.py'));
            $output = shell_exec("python $script $arg 2>&1");

            if (!$output) {
                return $empty;
            }

            // Script prints JSON di baris terakhir; strip BOM.
            $lines = explode("\n", trim($output));
            $json = preg_replace('/^\xEF\xBB\xBF/', '', trim(end($lines)));

            $result = json_decode($json, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                Log::warning('Sentiment JSON decode error: ' . json_last_error_msg() . ' | ' . \Illuminate\Support\Str::limit($json, 200));
                return $empty;
            }

            $tags = $result['tags'] ?? null;
            if (is_array($tags)) {
                $tags = implode(', ', $tags);
            }

            $processingMs = (microtime(true) - $startMs) * 1000;

            $payload = [
                'sentiment' => $result['sentiment'] ?? null,
                'tags' => $tags,
                'confidence' => isset($result['confidence']) ? (float) $result['confidence'] : null,
                'processing_ms' => round($processingMs, 2),
            ];

            // Cache sukses 1 minggu — comment pendek sering berulang.
            Cache::put($cacheKey, $payload, now()->addDays(7));

            return $payload;
        } catch (\Throwable $e) {
            Log::error('Sentiment analysis error: ' . $e->getMessage());

            // Cache failure singkat agar burst teks gagal tidak spam Python call.
            Cache::put($cacheKey, $empty, now()->addMinutes(1));

            return $empty;
        }
    }
}
