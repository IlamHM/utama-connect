<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminLog extends Model
{
    protected $fillable = [
        'admin_id',
        'action',
        'target_type',
        'target_id',
        'detail',
        'ip',
    ];

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    /**
     * Catat audit log TANPA throw exception — aksi admin utama tetap
     * berhasil meski logging gagal (kegagalan hanya ke laravel.log).
     */
    public static function record(
        string $action,
        ?string $targetType = null,
        ?string $targetId = null,
        ?string $detail = null,
    ): void {
        try {
            self::create([
                'admin_id'    => auth()->id(),
                'action'      => $action,
                'target_type' => $targetType,
                'target_id'   => $targetId !== null ? (string) $targetId : null,
                'detail'      => $detail,
                'ip'          => request()?->ip(),
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Audit log failed: ' . $e->getMessage());
        }
    }
}
