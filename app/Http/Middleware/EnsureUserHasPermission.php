<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasPermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        if (! $request->user()?->hasPermission($permissions)) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki hak akses untuk aksi ini.');
        }

        return $next($request);
    }
}
