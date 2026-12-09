<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (!$user || !$user->ehAdmin() || $user->is_suspended) {
            abort(403, 'Acesso restrito à administração.');
        }
        return $next($request);
    }
}
