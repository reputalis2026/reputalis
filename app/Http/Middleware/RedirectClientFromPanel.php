<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;

class RedirectClientFromPanel extends Authenticate
{
    /**
     * @param  array<int, string>  $guards
     */
    public function handle($request, Closure $next, ...$guards)
    {
        $user = $request->user() ?? Filament::auth()->user();

        if ($user?->isClientOwner()) {
            Filament::auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/login');
        }

        return parent::handle($request, $next, ...$guards);
    }
}
