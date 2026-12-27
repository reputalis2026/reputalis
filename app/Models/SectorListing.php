<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SectorListing extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'sector',
        'period',
        'original_filename',
        'place_count',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'string',
            'period' => 'date',
            'place_count' => 'integer',
        ];
    }

    public function places(): HasMany
    {
        return $this->hasMany(SectorPlace::class, 'listing_id');
    }
}
