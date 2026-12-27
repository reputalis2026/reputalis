<?php

namespace App\Support\Pulse;

use App\Models\Client;

class PulsePath
{
    public static function isPreview(): bool
    {
        return request()->is('pulse-vista', 'pulse-vista/*');
    }

    public static function url(Client $client, string $suffix = ''): string
    {
        if ($suffix !== '' && ! str_starts_with($suffix, '/')) {
            $suffix = '/'.$suffix;
        }

        $root = self::isPreview() ? '/pulse-vista/' : '/pulse/';

        return url($root.$client->code.$suffix);
    }
}
