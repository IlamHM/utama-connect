<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Logger khusus sentiment analysis → channel `sentiment_analysis`
 * (storage/logs/sentiment_analysis.log, daily, 14 hari), terpisah dari laravel.log.
 */
class SentimentLogger
{
    /**
     * Log satu hasil analisa.
     * $type: FEED|FORUM|COMMENT. $sentiment: positive|neutral|negative|null.
     * $text dipotong 120 char. $confidence 0-1, $processingMs dalam ms.
     */
    public static function log(
        string $type,
        $contentId,
        ?string $text,
        ?string $sentiment,
        $userId = null,
        ?float $confidence = null,
        ?float $processingMs = null
    ): void {
        $message = sprintf(
            '[%s] ID:%s | User:%s | Text:"%s" | Sentiment:%s | Confidence:%s | Processing:%s',
            strtoupper($type),
            $contentId ?? '-',
            $userId ?? '-',
            Str::limit((string) $text, 120),
            $sentiment ?? 'null',
            $confidence !== null ? number_format($confidence, 2) : '-',
            $processingMs !== null ? round($processingMs / 1000, 3) . 's' : '-'
        );

        Log::channel('sentiment_analysis')->info($message);
    }

    /** Wrapper: log langsung dari payload SentimentAnalyzer::analyze(). */
    public static function logResult(
        string $type,
        $contentId,
        ?string $text,
        array $result,
        $userId = null
    ): void {
        self::log(
            $type,
            $contentId,
            $text,
            $result['sentiment'] ?? null,
            $userId,
            isset($result['confidence']) ? (float) $result['confidence'] : null,
            isset($result['processing_ms']) ? (float) $result['processing_ms'] : null
        );
    }
}
