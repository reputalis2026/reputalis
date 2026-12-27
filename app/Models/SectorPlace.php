<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SectorPlace extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'listing_id',
        'name',
        'address',
        'postal_code',
        'rating',
        'reviews',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'string',
            'listing_id' => 'string',
            'rating' => 'float',
            'reviews' => 'integer',
        ];
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(SectorListing::class, 'listing_id');
    }
}
