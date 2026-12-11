<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Extra Credit: Records sensitive administrative & supervisory actions
 * (approvals, rejections, grading, assignments, exports) into `audit_logs`.
 */
class AuditLogMiddleware
{
    public function handle(Request $request, Closure $next, ?string $action = null): Response
    {
        $response = $next($request);

        // Log successful (2xx / 3xx) actions so audit trail stays accurate.
        if ($response->getStatusCode() < 400) {
            $routeName = $request->route()?->getName() ?? $request->path();

            AuditLog::create([
                'user_id' => $request->user()?->id,
                'action' => $action ?: $routeName,
                'method' => $request->method(),
                'path' => '/'.ltrim($request->path(), '/'),
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 500),
                'metadata' => [
                    'route' => $routeName,
                    'status_code' => $response->getStatusCode(),
                    'role' => $request->user()?->role?->name,
                ],
                'created_at' => now(),
            ]);
        }

        return $response;
    }
}
