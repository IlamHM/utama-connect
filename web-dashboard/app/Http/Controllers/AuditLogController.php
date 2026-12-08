<?php

namespace App\Http\Controllers;

use App\Models\AdminLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Audit log tindakan admin (G21) - halaman riwayat.
 * Semua aksi admin signifikan direkam lewat AdminLog::record().
 */
class AuditLogController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role:Admin');
    }

    public function index(Request $request): View
    {
        $query = AdminLog::with('admin')->latest('id');

        // Filter by action prefix (user., moderation., feeds., forum.)
        if ($action = $request->input('action')) {
            $query->where('action', 'like', "{$action}%");
        }

        // Search by detail / admin name
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('detail', 'like', "%{$search}%")
                    ->orWhere('action', 'like', "%{$search}%")
                    ->orWhereHas('admin', fn ($a) => $a->where('name', 'like', "%{$search}%"));
            });
        }

        return view('audit.index', [
            'logs'       => $query->paginate(20)->withQueryString(),
            'search'     => $search,
            'actionFilter' => $action,
            'actions'    => AdminLog::query()
                ->select('action')
                ->distinct()
                ->orderBy('action')
                ->pluck('action'),
        ]);
    }
}
