<?php

namespace App\Http\Middleware;

use App\Support\Roles;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleBasedPanelMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        $panelId = Filament::getCurrentPanel()?->getId();

        if (! $panelId) {
            return $next($request);
        }

        // Executives may hop between panels; everyone else is pinned to theirs.
        if ($user->isExecutive()) {
            return $next($request);
        }

        if ($user->isStaff() && $panelId !== 'admin') {
            return redirect()->route('filament.admin.pages.dashboard');
        }

        if ($user->role === Roles::CLIENT && $panelId !== 'client') {
            return redirect()->route('filament.client.pages.dashboard');
        }

        if ($user->role === Roles::SUPPLIER && $panelId !== 'supplier') {
            return redirect()->route('filament.supplier.pages.dashboard');
        }

        return $next($request);
    }
}
