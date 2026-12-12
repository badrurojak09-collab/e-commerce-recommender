<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user() || !$request->user()->hasAdminAccess()) {
            abort(403, 'Halaman ini hanya untuk administrator atau owner.');
        }

        return $next($request);
    }
}
