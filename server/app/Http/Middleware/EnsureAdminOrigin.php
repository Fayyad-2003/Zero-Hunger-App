<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminOrigin
{
    public function handle(Request $request, Closure $next): Response
    {
        $origin = $request->headers->get('Origin');

        abort_unless(
            is_string($origin) && $origin === config('admin.origin'),
            403,
            'مصدر الطلب غير مسموح.',
        );

        return $next($request);
    }
}
