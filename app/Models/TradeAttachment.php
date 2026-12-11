<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Throwable;

#[Guarded('id')]
final class TradeAttachment extends Model
{
    /*
    |--------------------------------------------------------------------------
    | Accessors, Mutators & Casts
    |--------------------------------------------------------------------------
    */
    protected function casts(): array
    {
        return [
            'size'       => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */
    public function trade(): BelongsTo
    {
        return $this->belongsTo(related: Trade::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Custom Functions
    |--------------------------------------------------------------------------
    */
    public function url(): string
    {
        return route('attachments.show', $this);
    }

    public function temporaryUrl(int $minutes = 30): string|null
    {
        try {
            return Storage::disk(name: $this->disk)
                ->temporaryUrl(path: $this->path, expiration: now()->addMinutes($minutes));
        } catch (Throwable) {
            return null;
        }
    }
}
