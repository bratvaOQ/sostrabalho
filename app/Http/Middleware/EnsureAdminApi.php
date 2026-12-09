<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminApi
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $token = $request->attributes->get('api_token');

        if (!$user || !$user->ehAdmin() || $user->is_suspended || !$token || !str_starts_with((string) $token->nome, 'admin-2fa:')) {
            return response()->json(['message' => 'Acesso administrativo exige autenticação em duas etapas. Entre novamente pelo acesso administrativo.'], 403);
        }

        return $next($request);
    }
}
