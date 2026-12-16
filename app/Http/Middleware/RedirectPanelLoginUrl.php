<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectPanelLoginUrl
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('admin/login') && $request->isMethod('GET')) {
            return redirect('/login');
        }

        return $next($request);
    }
}
