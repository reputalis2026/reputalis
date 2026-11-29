<?php

namespace App\Http\Controllers;

use App\Models\PulsePushSubscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PulsePushController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $client = $this->client($request);
        if ($client instanceof JsonResponse) {
            return $client;
        }

        $validated = $request->validate([
            'endpoint' => ['required', 'string', 'max:2000', 'starts_with:https://'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
        ]);

        $endpoint = $validated['endpoint'];
        if (str_contains($endpoint, ' ')) {
            return response()->json(['message' => 'Suscripción no válida'], 422);
        }

        PulsePushSubscription::query()->updateOrCreate(
            ['endpoint_hash' => hash('sha256', $endpoint)],
            [
                'user_id' => $request->user()->id,
                'client_id' => $client->id,
                'endpoint' => $endpoint,
                'public_key' => $validated['keys']['p256dh'],
                'auth_token' => $validated['keys']['auth'],
                'content_encoding' => 'aes128gcm',
            ],
        );

        return response()->json(['ok' => true]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => ['required', 'string', 'max:2000'],
        ]);

        PulsePushSubscription::query()
            ->where('user_id', $request->user()->id)
            ->where('endpoint_hash', hash('sha256', $validated['endpoint']))
            ->delete();

        return response()->json(['ok' => true]);
    }

    private function client(Request $request): JsonResponse|\App\Models\Client
    {
        $user = $request->user();
        $client = $user?->ownedClient;
        if (! $user || ! $user->isClientOwner() || ! $client || ! $client->is_active) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        return $client;
    }
}
