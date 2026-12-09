<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user() || !$request->user()->ehSuperAdmin()) {
            abort(403, 'Somente o superadministrador pode realizar esta ação.');
        }
        return $next($request);
    }
}
