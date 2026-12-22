<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->role !== $role) {
            if ($request->expectsJson()) {
                abort(403, 'Anda tidak memiliki hak akses untuk halaman ini.');
            }

            return redirect($user->isAdmin() ? route('admin.registrations.index') : route('parent.dashboard'))
                ->with('error', 'Anda dialihkan ke dashboard sesuai peran akun Anda.');
        }

        return $next($request);
    }
}
