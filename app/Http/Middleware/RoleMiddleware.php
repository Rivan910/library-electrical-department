<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $userRole = strtolower(trim((string) ($request->user()?->role ?? '')));
        $allowedRoles = array_map(fn (string $role) => strtolower(trim($role)), $roles);

        if ($userRole === '' || !in_array($userRole, $allowedRoles, true)) {
            abort(403, 'Anda tidak memiliki akses.');
        }

        return $next($request);
    }
}