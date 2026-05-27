<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string  $roles
     * @return mixed
     *
     * @throws \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException
     */
    public function handle(Request $request, Closure $next, string $roles)
    {
        if (!$request->user()) {
            throw new AccessDeniedHttpException('Non authentifié');
        }

        $allowedRoles = array_map('trim', explode(',', $roles));
        $userRole = $request->user()->role->nom;

        if (!in_array($userRole, $allowedRoles)) {
            throw new AccessDeniedHttpException('Accès non autorisé');
        }

        return $next($request);
    }
} 