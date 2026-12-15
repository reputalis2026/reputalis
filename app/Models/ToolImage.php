<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ToolImage extends Model
{
    protected $table = 'tool_images';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'name',
        'path',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'string',
            'uploaded_by' => 'string',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $image): void {
            if (blank($image->id)) {
                $image->id = (string) Str::uuid();
            }
        });
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function downloadFilename(): string
    {
        $base = trim($this->name);
        $base = preg_replace('/[^\p{L}\p{N}\s._-]+/u', '', $base) ?? '';
        $base = trim((string) preg_replace('/\s+/', ' ', $base));
        if ($base === '') {
            $base = 'imagen';
        }

        $extension = strtolower(pathinfo($this->path, PATHINFO_EXTENSION));
        if ($extension !== '' && ! str_ends_with(strtolower($base), '.'.$extension)) {
            $base .= '.'.$extension;
        }

        return $base;
    }
}
