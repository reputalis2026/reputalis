@php
    $periodItems = $periodItems ?? [
        ['acumulado', 'Acumulado'],
        ['hoy', 'Hoy'],
        ['7', '7 días'],
        ['30', '30 días'],
    ];
@endphp
<nav class="periods{{ count($periodItems) > 4 ? ' is-five' : '' }}" aria-label="Periodo">
    @foreach($periodItems as [$key, $label])
        <a href="?periodo={{ $key }}" class="{{ (string) $period === (string) $key ? 'is-on' : '' }}">{{ $label }}</a>
    @endforeach
</nav>
