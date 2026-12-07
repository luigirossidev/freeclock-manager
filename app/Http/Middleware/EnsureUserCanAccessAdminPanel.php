<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Filament\Models\Contracts\FilamentUser;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Il server MCP è riservato a chi può accedere al pannello admin
 * (stessa regola di User::canAccessPanel, es. dominio email ADMIN_EMAIL_DOMAIN).
 */
class EnsureUserCanAccessAdminPanel
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof FilamentUser || ! $user->canAccessPanel(Filament::getPanel('admin'))) {
            abort(403, 'Utente non autorizzato al pannello admin.');
        }

        return $next($request);
    }
}
