<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        if (!auth()->check()) {
            return redirect('login');
        }

        $user = auth()->user();

        // Le vice-proviseur cumule par défaut les prérogatives de censeur s'il n'y a pas encore de censeur dédié
        if (in_array($user->role, $roles) || ($user->role === 'vice_principal' && in_array('censeur', $roles))) {
            return $next($request);
        }

        abort(403, 'Unauthorized action.');
    }
}
