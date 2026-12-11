<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $logs = AuditLog::with('user.role')
            ->when($search !== '', function ($q) use ($search) {
                $q->where('action', 'like', "%{$search}%")
                    ->orWhere('path', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
            })
            ->latest('created_at')
            ->take(100)
            ->get();

        return view('admin.audit-logs', [
            'logs' => $logs,
            'search' => $search,
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));

        $logs = AuditLog::with('user.role')
            ->when($search !== '', function ($q) use ($search) {
                $q->where('action', 'like', "%{$search}%")
                    ->orWhere('path', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
            })
            ->latest('created_at')
            ->take(100)
            ->get();

        return response()->json([
            'count' => $logs->count(),
            'data' => $logs->map(fn (AuditLog $log) => [
                'id' => $log->id,
                'user_name' => $log->user?->name ?? 'System / Guest',
                'role' => $log->user?->role?->name ?? '—',
                'action' => $log->action,
                'method' => $log->method,
                'path' => $log->path,
                'ip_address' => $log->ip_address,
                'created_at' => $log->created_at?->format('M d, Y h:i A'),
            ])->values(),
        ]);
    }
}
