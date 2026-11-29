<?php

namespace App\Support\Pulse;

use App\Models\Client;
use App\Models\ClientExternalReputationAlert;
use App\Models\ClientExternalReputationSnapshot;
use App\Models\CsatSurvey;
use App\Models\PulsePushSubscription;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Psr7\HttpFactory;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Throwable;

/**
 * Avisos de la PWA al móvil. No interrumpe la encuesta ni el sync si el envío falla.
 */
final class PulsePush
{
    public function queueAfterSurvey(Client $client, CsatSurvey $survey): void
    {
        $this->later(function () use ($client, $survey): void {
            $this->afterSurvey($client, $survey);
        });
    }

    public function queueAfterSnapshot(Client $client, ?ClientExternalReputationSnapshot $snapshot, ?ClientExternalReputationAlert $alert): void
    {
        if ($snapshot === null) {
            return;
        }

        $this->later(function () use ($client, $snapshot, $alert): void {
            $this->afterSnapshot($client, $snapshot, $alert);
        });
    }

    public function afterSurvey(Client $client, CsatSurvey $survey): void
    {
        try {
            if (! $this->hasDevices($client)) {
                return;
            }

            if (in_array((int) $survey->score, [1, 2, 3], true)) {
                $survey->loadMissing(['improvementOption', 'employee']);
                $label = $survey->improvementOption?->labelForLocale('es');
                $title = is_string($label) && $label !== '' ? $label : 'Valoración de '.$survey->score.'★';
                $employee = trim((string) ($survey->employee?->name ?? ''));
                $body = 'Valoración de '.$survey->score.'★';
                if ($employee !== '') {
                    $body .= ' · '.$employee;
                }
                $this->deliver($client, $title, $body, '/pulse/'.$client->code.'/alertas', 'alerta-'.$survey->id);
            }

            [$surveys, $google] = $this->series($client);
            $before = array_values(array_filter(
                $surveys,
                fn (array $row): bool => $row['id'] !== (string) $survey->id,
            ));
            $this->deliverFreshNotes($client, $surveys, $google, $before, $google);
        } catch (Throwable $e) {
            Log::warning('pulse.push.survey_failed', ['message' => $e->getMessage()]);
        }
    }

    public function afterSnapshot(Client $client, ClientExternalReputationSnapshot $snapshot, ?ClientExternalReputationAlert $alert): void
    {
        try {
            if (! $this->hasDevices($client)) {
                return;
            }

            if ($alert !== null) {
                [$title, $body] = $this->googleCopy($alert);
                $this->deliver($client, $title, $body, '/pulse/'.$client->code.'/alertas', 'alerta-google-'.$alert->id);
            }

            [$surveys, $google] = $this->series($client);
            $before = array_values(array_filter(
                $google,
                fn (array $row): bool => $row['id'] !== (string) $snapshot->id,
            ));
            $this->deliverFreshNotes($client, $surveys, $google, $surveys, $before);
        } catch (Throwable $e) {
            Log::warning('pulse.push.snapshot_failed', ['message' => $e->getMessage()]);
        }
    }

    /**
     * @param  list<array{id: string, text?: string}>  $after
     * @param  list<array{id: string}>  $before
     * @return list<array{id: string, text?: string}>
     */
    public static function freshItems(array $after, array $before, int $limit = 3): array
    {
        $known = array_fill_keys(array_column($before, 'id'), true);
        $fresh = [];
        foreach ($after as $item) {
            if (isset($known[$item['id']])) {
                continue;
            }
            $fresh[] = $item;
            if (count($fresh) >= $limit) {
                break;
            }
        }

        return $fresh;
    }

    public static function appPath(string $path): string
    {
        if (preg_match('#^/pulse(?:/|$)#', $path) !== 1) {
            return '/pulse';
        }
        if ($path === '/pulse/salir' || str_starts_with($path, '/pulse/salir/')) {
            return '/pulse';
        }

        return $path;
    }

    /**
     * @param  list<array{id: string, at: mixed, score: int}>  $surveys
     * @param  list<array{id: string, at: mixed, rating: float|null, reviews: int}>  $google
     * @param  list<array{id: string, at: mixed, score: int}>  $surveysBefore
     * @param  list<array{id: string, at: mixed, rating: float|null, reviews: int}>  $googleBefore
     */
    private function deliverFreshNotes(Client $client, array $surveys, array $google, array $surveysBefore, array $googleBefore): void
    {
        $notes = new PulseNotifications;
        $after = $notes->build($this->plainSurveys($surveys), $this->plainGoogle($google));
        $before = $notes->build($this->plainSurveys($surveysBefore), $this->plainGoogle($googleBefore));
        foreach (self::freshItems($after, $before) as $item) {
            $this->deliver(
                $client,
                'Notificación',
                (string) $item['text'],
                '/pulse/'.$client->code.'/notificaciones',
                'nota-'.$item['id'],
            );
        }
    }

    private function deliver(Client $client, string $title, string $body, string $path, string $tag): void
    {
        $public = (string) config('elpulso.vapid.public_key');
        $private = (string) config('elpulso.vapid.private_key');
        if ($public === '' || $private === '' || $client->owner_id === null) {
            return;
        }

        $devices = PulsePushSubscription::query()
            ->where('client_id', $client->id)
            ->where('user_id', $client->owner_id)
            ->get();
        if ($devices->isEmpty()) {
            return;
        }

        $payload = json_encode([
            'title' => mb_substr($title, 0, 80),
            'body' => mb_substr($body, 0, 180),
            'url' => self::appPath($path),
            'tag' => mb_substr($tag, 0, 64),
        ], JSON_UNESCAPED_UNICODE);
        if (! is_string($payload)) {
            return;
        }

        $factory = new HttpFactory;
        $webPush = new WebPush(
            [
                'VAPID' => [
                    'subject' => (string) config('elpulso.vapid.subject'),
                    'publicKey' => $public,
                    'privateKey' => $private,
                ],
            ],
            ['TTL' => 86400, 'urgency' => 'high'],
            new HttpClient(['timeout' => 8, 'connect_timeout' => 4]),
            $factory,
            $factory,
        );

        foreach ($devices as $device) {
            $webPush->queueNotification(Subscription::create([
                'endpoint' => $device->endpoint,
                'publicKey' => $device->public_key,
                'authToken' => $device->auth_token,
                'contentEncoding' => $device->content_encoding ?: 'aes128gcm',
            ]), $payload);
        }

        foreach ($webPush->flush() as $report) {
            if ($report->isSubscriptionExpired()) {
                PulsePushSubscription::query()->where('endpoint_hash', hash('sha256', $report->getEndpoint()))->delete();
                continue;
            }
            if (! $report->isSuccess()) {
                Log::info('pulse.push.rejected', ['reason' => $report->getReason()]);
            }
        }
    }

    private function hasDevices(Client $client): bool
    {
        if ($client->owner_id === null) {
            return false;
        }

        return PulsePushSubscription::query()
            ->where('client_id', $client->id)
            ->where('user_id', $client->owner_id)
            ->exists();
    }

    /**
     * @return array{0: list<array{id: string, at: \Carbon\Carbon, score: int}>, 1: list<array{id: string, at: \Carbon\Carbon, rating: float|null, reviews: int}>}
     */
    private function series(Client $client): array
    {
        $surveys = CsatSurvey::query()
            ->where('client_id', $client->id)
            ->orderBy('created_at')
            ->get(['id', 'score', 'created_at'])
            ->map(fn ($row): array => [
                'id' => (string) $row->id,
                'at' => $row->created_at->copy()->timezone('Europe/Madrid'),
                'score' => (int) $row->score,
            ])
            ->all();

        $google = $client->externalReputationSnapshots()
            ->reorder()
            ->orderBy('captured_at')
            ->get(['id', 'captured_at', 'snapshot_date', 'rating', 'reviews_total'])
            ->map(function ($row): ?array {
                $at = $row->captured_at ?? $row->snapshot_date;
                if ($at === null) {
                    return null;
                }

                return [
                    'id' => (string) $row->id,
                    'at' => $at->copy()->timezone('Europe/Madrid'),
                    'rating' => $row->rating !== null ? (float) $row->rating : null,
                    'reviews' => (int) $row->reviews_total,
                ];
            })
            ->filter()
            ->values()
            ->all();

        return [$surveys, $google];
    }

    /**
     * @param  list<array{id: string, at: mixed, score: int}>  $surveys
     * @return list<array{at: mixed, score: int}>
     */
    private function plainSurveys(array $surveys): array
    {
        return array_map(fn (array $row): array => [
            'at' => $row['at'],
            'score' => $row['score'],
        ], $surveys);
    }

    /**
     * @param  list<array{id: string, at: mixed, rating: float|null, reviews: int}>  $google
     * @return list<array{at: mixed, rating: float|null, reviews: int}>
     */
    private function plainGoogle(array $google): array
    {
        return array_map(fn (array $row): array => [
            'at' => $row['at'],
            'rating' => $row['rating'],
            'reviews' => $row['reviews'],
        ], $google);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function googleCopy(ClientExternalReputationAlert $alert): array
    {
        if ((int) $alert->delta_stars_1 > 0) {
            $n = (int) $alert->delta_stars_1;
            $title = $n === 1 ? 'Nueva reseña de 1★' : $n.' nuevas reseñas de 1★';

            return [$title, $title.' que requiere tu atención.'];
        }
        if ((int) $alert->delta_stars_2 > 0) {
            $n = (int) $alert->delta_stars_2;
            $title = $n === 1 ? 'Nueva reseña de 2★' : $n.' nuevas reseñas de 2★';

            return [$title, $title.' que requiere tu atención.'];
        }
        if ($alert->isTotalDropAnomaly()) {
            return ['Bajada del total de reseñas', 'El total de reseñas ha cambiado entre dos lecturas.'];
        }

        return ['Aviso de Google', 'Hay un cambio en las reseñas de Google.'];
    }

    private function later(callable $callback): void
    {
        app()->terminating(function () use ($callback): void {
            try {
                $callback();
            } catch (Throwable $e) {
                Log::warning('pulse.push.failed', ['message' => $e->getMessage()]);
            }
        });
    }
}
