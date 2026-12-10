<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * @property int $id
 * @property int $trade_id
 * @property string $disk
 * @property string $path
 * @property string $original_name
 * @property string $mime_type
 * @property int $size
 * @property string|null $caption
 * @property int $sort_order
 */
#[Fillable([
    'trade_id',
    'disk',
    'path',
    'original_name',
    'mime_type',
    'size',
    'caption',
    'sort_order',
])]
final class TradeAttachment extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /**
     * The position this screenshot belongs to.
     *
     * @return BelongsTo<Trade, $this>
     */
    public function trade(): BelongsTo
    {
        return $this->belongsTo(related: Trade::class);
    }

    /**
     * Build the authenticated URL used to display the screenshot.
     */
    public function url(): string
    {
        return route('attachments.show', $this);
    }

    /**
     * Build a short-lived signed URL for the private attachment.
     */
    public function temporaryUrl(int $minutes = 30): ?string
    {
        try {
            return Storage::disk(name: $this->disk)
                ->temporaryUrl(path: $this->path, expiration: now()->addMinutes($minutes));
        } catch (Throwable) {
            return null;
        }
    }
}
