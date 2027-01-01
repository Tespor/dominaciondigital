<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSecondFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        // Zona VPN (panel gerencial): sin segundo factor, solo correos de gerentes.
        if (config('app.zone') === 'vpn') {
            if (Auth::check()
                && ! in_array(strtolower(Auth::user()->email), config('app.managers'), true)
                && ! $request->routeIs('logout')) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                abort(403, 'Acceso solo para gerentes.');
            }
            return $next($request);
        }
        
        // Sin sesión iniciada, o ya verificado: pasa.
        if (! Auth::check() || $request->session()->get('second_factor_ok')) {
            return $next($request);
        }

        // Pantallas del propio segundo factor, cerrar sesión y los scripts de Livewire.
        if ($request->routeIs('second-factor.*', 'logout')
            || $request->is('livewire/*.js', 'livewire/*.js.map')) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(403, 'Falta verificar el segundo factor.');
        }

        return redirect()->route('second-factor.choose');
    }
}
