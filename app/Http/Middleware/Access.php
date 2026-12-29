<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class Access
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();
        if ($user && ! $user->active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/masuk')->withErrors(['email' => 'Akun belum aktif. Hubungi admin KosLink.']);
        }
        if ($roles) {
            abort_unless($user && in_array($user->role, $roles, true), 403);
        }

        return $next($request);
    }
}
