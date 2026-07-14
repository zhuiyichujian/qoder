<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LogActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (!auth()->check()) {
            return;
        }
        // 只记录写操作
        if (!in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'])) {
            return;
        }
        $action = match ($request->method()) {
            'POST'   => 'create',
            'PUT', 'PATCH' => 'update',
            'DELETE' => 'delete',
            default  => 'other',
        };
        ActivityLog::record(
            $action,
            $this->guessModule($request),
            $request->method() . ' ' . $request->path(),
        );
    }

    private function guessModule(Request $request): string
    {
        $segments = $request->segments();
        // /admin/users -> users
        if (count($segments) >= 2 && $segments[0] === 'admin') {
            return $segments[1];
        }
        return $segments[0] ?? 'unknown';
    }
}
