<?php

namespace App\Http\Middleware;

use App\Filament\Resources\ClientResource;
use App\Models\Client;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthorizePulsePreview
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user && ($user->isSuperAdmin() || $user->isDistributor()), 403);

        $client = Client::query()->where('code', $request->route('client_code'))->firstOrFail();
        abort_unless(ClientResource::canView($client), 403);
        abort_unless($client->is_active, 403);

        app()->instance('pulse.preview.client', $client);

        return $next($request);
    }
}
