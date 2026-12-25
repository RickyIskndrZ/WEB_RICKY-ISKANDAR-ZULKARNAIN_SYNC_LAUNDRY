<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        $user = auth()->user();
        $userLevel = $user->level?->level_name ?? '';

        $roleMap = [
            'admin' => 'Administrator',
            'operator' => 'Operator',
            'pimpinan' => 'Pimpinan'
        ];

        $allowedLevels = array_map(function($role) use ($roleMap) {
            return $roleMap[$role] ?? '';
        }, $roles);

        if (in_array($userLevel, $allowedLevels)) {
            return $next($request);
        }

        abort(403, 'Akses ditolak. Anda tidak memiliki izin untuk halaman ini.');
    }
}
