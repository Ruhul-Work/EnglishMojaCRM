<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route middleware `perm:a,b`: the user needs at least one of the listed
 * permission slugs (admins always pass through Gate::before).
 */
class EnsureHasAnyPermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();
        abort_unless($user && collect($permissions)->contains(fn ($p) => $user->can($p)), 403);

        return $next($request);
    }
}
