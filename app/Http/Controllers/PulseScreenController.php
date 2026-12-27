<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\CsatSurvey;
use App\Support\Pulse\FakePulseSector;
use App\Support\Pulse\PulsePath;
use App\Support\SectorComparison\SectorListingComparison;
use App\Support\Pulse\PulseMetrics;
use App\Support\Pulse\PulseNotifications;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PulseScreenController extends Controller
{
    public function __construct(private readonly PulseMetrics $metrics) {}

    public function entry(string $clientCode): View
    {
        return $this->home(request(), $clientCode, true);
    }

    public function home(Request $request, string $clientCode, bool $launch = false): View
    {
        $client = $this->client($clientCode);

        $home = $this->metrics->home($client, $this->readSurveys($request));
        $home['notifications'] = (new PulseNotifications)->forClient($client, $this->readNotificationIds($request))['unread'];

        return view('pulse.home', array_merge($this->frame($client, 'Inicio', null, false), [
            'home' => $home,
            'externalError' => $this->metrics->externalError($client),
            'links' => $this->links($client),
            'sector' => $this->sectorData($client),
            'pulseBoot' => $launch ? 'launch' : 'app',
        ]));
    }

    public function interna(Request $request, string $clientCode): View
    {
        $client = $this->client($clientCode);
        $period = $this->period($request);

        return view('pulse.interna', array_merge($this->frame($client, 'Reputación interna'), [
            'period' => $period,
            'summary' => $this->metrics->internalSummary($client->id, $period),
            'months' => $this->metrics->internalMonths($client->id),
        ]));
    }

    public function externa(Request $request, string $clientCode): View
    {
        $client = $this->client($clientCode);
        $period = $this->period($request);

        return view('pulse.externa', array_merge($this->frame($client, 'Reputación externa'), [
            'period' => $period,
            'summary' => $this->metrics->externalSummary($client, $period),
            'months' => $this->metrics->externalMonths($client),
            'error' => $this->metrics->externalError($client),
        ]));
    }

    public function sector(string $clientCode): View
    {
        $client = $this->client($clientCode);

        return view('pulse.sector', array_merge($this->frame($client, 'Comparativa sector'), [
            'sector' => $this->sectorData($client),
        ]));
    }

    public function sectorLista(string $clientCode): View
    {
        $client = $this->client($clientCode);

        return view('pulse.sector-lista', array_merge($this->frame($client, 'Comparativa sector', PulsePath::url($client, '/sector')), [
            'sector' => $this->sectorData($client),
        ]));
    }

    public function equipo(Request $request, string $clientCode): View
    {
        $client = $this->client($clientCode);
        $period = $this->period($request);

        return view('pulse.equipo', array_merge($this->frame($client, 'Equipo'), [
            'period' => $period,
            'team' => $this->metrics->team($client, $period),
        ]));
    }

    public function empleado(Request $request, string $clientCode, string $employee): View
    {
        $client = $this->client($clientCode);
        $period = $this->period($request);
        $detail = $this->metrics->employee($client, $employee, $period);
        abort_if($detail === null, 404);

        return view('pulse.empleado', array_merge($this->frame($client, $detail['name'], PulsePath::url($client, '/equipo')), [
            'period' => $period,
            'employee' => $detail,
        ]));
    }

    public function mejoras(Request $request, string $clientCode): View
    {
        $client = $this->client($clientCode);
        $period = $this->period($request);

        return view('pulse.mejoras', array_merge($this->frame($client, 'Puntos de mejora'), [
            'period' => $period,
            'report' => $this->metrics->improvements($client, $period),
        ]));
    }

    public function mejora(Request $request, string $clientCode, string $option): View
    {
        $client = $this->client($clientCode);
        $period = $this->period($request);
        $detail = $this->metrics->improvementDetail($client, $option, $period);
        abort_if($detail === null, 404);

        return view('pulse.mejora', array_merge($this->frame($client, $detail['label'], PulsePath::url($client, '/mejoras')), [
            'period' => $period,
            'detail' => $detail,
        ]));
    }

    public function alertas(Request $request, string $clientCode): View
    {
        $client = $this->client($clientCode);
        $filter = $request->query('filtro') === 'sin_leer' ? 'sin_leer' : 'todas';

        return view('pulse.alertas', array_merge($this->frame($client, 'Alertas'), [
            'filter' => $filter,
            'alerts' => $this->metrics->alerts($client, $this->readSurveys($request), $filter === 'sin_leer'),
        ]));
    }

    public function readAlert(string $clientCode, string $alert): Response
    {
        if (PulsePath::isPreview()) {
            $this->client($clientCode);

            return response()->noContent();
        }

        $client = $this->client($clientCode);
        $row = $client->externalReputationAlerts()->whereKey($alert)->firstOrFail();
        $row->markAsRead();

        return response()->noContent();
    }

    public function readSurveyAlert(Request $request, string $clientCode, string $survey): Response
    {
        if (PulsePath::isPreview()) {
            $this->client($clientCode);

            return response()->noContent();
        }

        $client = $this->client($clientCode);
        $exists = CsatSurvey::query()
            ->where('client_id', $client->id)
            ->whereKey($survey)
            ->whereIn('score', [1, 2, 3])
            ->exists();
        abort_unless($exists, 404);

        $ids = $this->readSurveys($request);
        $ids[] = $survey;
        $request->session()->put('pulse_read_surveys', array_values(array_unique($ids)));

        return response()->noContent();
    }

    public function notificaciones(Request $request, string $clientCode): View
    {
        $client = $this->client($clientCode);
        $filter = $request->query('filtro') === 'sin_leer' ? 'sin_leer' : 'todas';

        return view('pulse.notificaciones', array_merge($this->frame($client, 'Notificaciones'), [
            'filter' => $filter,
            'notes' => (new PulseNotifications)->forClient($client, $this->readNotificationIds($request), $filter === 'sin_leer'),
            'readUrl' => PulsePath::url($client, '/notificaciones/leidas'),
        ]));
    }

    public function readNotifications(Request $request, string $clientCode): Response
    {
        if (PulsePath::isPreview()) {
            $this->client($clientCode);

            return response()->noContent();
        }

        $this->client($clientCode);
        $incoming = $request->input('ids', []);
        if (! is_array($incoming)) {
            $incoming = [];
        }

        $incoming = array_values(array_filter(
            $incoming,
            fn ($id): bool => is_string($id) && preg_match('/^[a-z0-9-]{1,80}$/', $id) === 1
        ));
        $ids = array_values(array_unique(array_merge($this->readNotificationIds($request), $incoming)));
        if (count($ids) > 200) {
            $ids = array_slice($ids, -200);
        }
        $request->session()->put('pulse_read_notifications', $ids);
        $request->session()->save();

        return response()->noContent();
    }

    public function soporte(string $clientCode): View
    {
        $client = $this->client($clientCode);
        $contact = $client->distributorSupportContact();

        return view('pulse.soporte', array_merge($this->frame($client, 'Soporte'), [
            'phone' => $contact['phone'],
            'email' => $contact['email'],
            'whatsapp' => $contact['whatsapp'],
            'contactName' => $contact['name'],
        ]));
    }

    /**
     * @return array<string, mixed>
     */
    private function sectorData(Client $client): array
    {
        return app(SectorListingComparison::class)->pulse($client)
            ?? (new FakePulseSector)->forClient($client);
    }

    private function client(string $clientCode): Client
    {
        if (PulsePath::isPreview()) {
            $preview = app('pulse.preview.client');
            abort_unless($preview instanceof Client && $preview->code === $clientCode, 404);

            return $preview;
        }

        $user = Auth::user();
        if (! $user || ! $user->isClientOwner() || ! $user->ownedClient || $user->ownedClient->code !== $clientCode) {
            abort(403);
        }

        $client = $user->ownedClient;
        if (! $client->is_active) {
            abort(403);
        }

        return $client;
    }

    /**
     * @return array<string, mixed>
     */
    private function frame(Client $client, string $heading, ?string $back = null, bool $chrome = true): array
    {
        return [
            'client' => $client,
            'showChrome' => $chrome,
            'heading' => $heading,
            'backUrl' => $back ?? PulsePath::url($client, '/inicio'),
            'homeUrl' => PulsePath::url($client, '/inicio'),
            'title' => $heading,
            'pulsePreview' => PulsePath::isPreview(),
            'pulseBase' => PulsePath::url($client),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function links(Client $client): array
    {
        $base = PulsePath::url($client);

        return [
            'interna' => $base.'/interna',
            'externa' => $base.'/externa',
            'sector' => $base.'/sector',
            'equipo' => $base.'/equipo',
            'mejoras' => $base.'/mejoras',
            'alertas' => $base.'/alertas',
            'notificaciones' => $base.'/notificaciones',
            'soporte' => $base.'/soporte',
        ];
    }

    private function period(Request $request): string
    {
        $incoming = trim((string) $request->query('periodo', ''));

        return in_array($incoming, PulseMetrics::PERIODS, true) ? $incoming : 'acumulado';
    }

    /**
     * @return array<int, string>
     */
    private function readSurveys(Request $request): array
    {
        return array_values(array_filter(
            (array) $request->session()->get('pulse_read_surveys', []),
            fn ($id): bool => is_string($id) && $id !== ''
        ));
    }

    /**
     * @return array<int, string>
     */
    private function readNotificationIds(Request $request): array
    {
        return array_values(array_filter(
            (array) $request->session()->get('pulse_read_notifications', []),
            fn ($id): bool => is_string($id) && $id !== ''
        ));
    }
}
