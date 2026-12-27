@extends('pulse.layout')

@php
    $fmt = \App\Support\Pulse\PulseFormat::class;
@endphp

@section('content')
    <main class="screen stack sector">
        <p class="sub">
            Competidores cercanos
            @if($sector['postal_code'] !== '')
                · {{ $sector['postal_code'] }}
            @endif
        </p>

        <div class="sector-kpis">
            <div class="sector-kpi">
                <span>Tu posición</span>
                @if (! empty($sector['empty']))
                    <strong>Sin negocios en tus códigos</strong>
                @elseif (! empty($sector['real']) && empty($sector['placed']))
                    <strong>Sin posición</strong>
                @else
                    <strong><b>{{ $fmt::ordinal($sector['position']) }}</b><span class="of"> / {{ $sector['analyzed'] }}</span></strong>
                @endif
            </div>
            <div class="sector-kpi is-analyzed">
                <span>Competidores analizados</span>
                <strong>{{ $fmt::integer($sector['analyzed']) }}</strong>
                <em>{{ $sector['ahead'] }} por delante · {{ $sector['behind'] }} por<br>detrás</em>
            </div>
        </div>

        @if ((int) ($sector['projection_stars'] ?? 0) > 0)
            <p class="sector-banner">
                Con {{ $fmt::integer($sector['projection_stars']) }} reseñas de 5★ puedes alcanzar
                la <b>{{ $fmt::ordinal($sector['projection_position'], true) }}</b> posición
            </p>
        @endif

        <section class="card sector-chart">
            <header>
                <h3>{{ ucfirst($sector['group_label'] ?? 'farmacias') }} por nota Google</h3>
                <span>{{ $sector['analyzed'] }} {{ $sector['group_label'] ?? 'farmacias' }}</span>
            </header>
            <div class="hist" role="img" aria-label="Farmacias por nota Google">
                <div class="hist-labels">
                    <span class="hist-avg-label" style="--x: {{ $sector['average_left'] }}%">Media {{ $fmt::decimal($sector['average'], 2) }}</span>
                    <span class="hist-you" style="--x: {{ $sector['you_left'] }}%">Tu farmacia · {{ $fmt::decimal($sector['your_rating'], 1) }}</span>
                </div>
                <div class="hist-plot">
                    <span class="hist-avg" style="left: {{ $sector['average_left'] }}%"></span>
                    @foreach($sector['histogram'] as $bar)
                        <span class="hist-col"><i class="{{ $bar['yours'] ? 'is-you' : '' }}" style="height: {{ $bar['height'] }}%"></i></span>
                    @endforeach
                </div>
                <div class="hist-axis">
                    @foreach ($sector['axis'] ?? ['3,5', '4,0', '4,5', '5,0'] as $tick)
                        <span>{{ $tick }}</span>
                    @endforeach
                </div>
                <p>Nota Google</p>
            </div>
        </section>

        <section class="sector-near">
            <h3>Quién está cerca de tu posición</h3>
            <p class="sub">{{ $sector['ahead'] }} competidores por delante · {{ $sector['behind'] }} por detrás</p>
            <p class="sector-banner">Estás en la <b>{{ $fmt::ordinal($sector['position'], true) }}</b> posición de {{ $sector['analyzed'] }}</p>
            <div class="card">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Pos.</th>
                            <th>{{ $sector['row_label'] ?? 'Farmacia' }}</th>
                            <th class="num">Nota</th>
                            <th class="num">Reseñas</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($sector['nearby'] as $row)
                            <tr class="{{ $row['is_you'] ? 'is-you' : '' }}">
                                <td>{{ $fmt::ordinal($row['position'], true) }}</td>
                                <td>{{ $row['name'] }}</td>
                                <td class="num">{{ $fmt::decimal($row['rating'], 1) }}</td>
                                <td class="num">{{ $fmt::integer($row['reviews']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="sector-hint">A igual nota Google, queda primero quien tiene más reseñas.</p>
            <a class="sector-list-btn" href="{{ url('/pulse/'.$client->code.'/sector/lista') }}">
                Ver lista completa ({{ $sector['analyzed'] }})
                <span aria-hidden="true">›</span>
            </a>
        </section>

        <section class="card sector-evo-card">
            <h3>Evolución de tu posición</h3>
            <p class="sub">{{ $sector['evolution_label'] ?? 'Últimos 6 meses' }}</p>
            <div class="sector-evo">
                @foreach($sector['evolution'] as $point)
                    <div>
                        <b>{{ $fmt::ordinal($point['position'], true) }}</b>
                        <span class="evo-track"><i class="{{ $loop->last ? 'is-last' : '' }}" style="height: {{ $point['height'] }}%"></i></span>
                        <em>{{ $point['label'] }}</em>
                    </div>
                @endforeach
            </div>
            <p class="sector-hint">Una posición menor indica una mejor clasificación.</p>
        </section>

        @if (($sector['territories'] ?? []) !== [])
        <section class="sector-zones">
            <h3>Tu posición territorial</h3>
            <div class="card">
                @foreach($sector['territories'] as $zone)
                    <table class="table">
                        <thead>
                            <tr>
                                <th>{{ $zone['kind'] }}</th>
                                <th class="num">Posición</th>
                                <th class="num">Delante</th>
                                <th class="num">Detrás</th>
                                <th class="num">Analizadas</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>{{ $zone['name'] }}</td>
                                <td class="num">{{ $fmt::ordinal($zone['position'], true) }}</td>
                                <td class="num">{{ $zone['ahead'] }}</td>
                                <td class="num">{{ $zone['behind'] }}</td>
                                <td class="num">{{ $zone['analyzed'] }}</td>
                            </tr>
                        </tbody>
                    </table>
                @endforeach
            </div>
        </section>
        @endif
    </main>
@endsection
