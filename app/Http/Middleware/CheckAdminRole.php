<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckAdminRole
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check()) {
            return redirect()->route('admin.login');
        }
        if (!auth()->user()->isActive()) {
            auth()->logout();
            return redirect()->route('admin.login')->with('error', '您的账号已被禁用');
        }
        return $next($request);
    }
}
