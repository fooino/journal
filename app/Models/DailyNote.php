<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property CarbonImmutable $note_date
 * @property string|null $pre_session_notes
 * @property string|null $post_session_notes
 * @property string|null $market_notes
 */
#[Fillable(['note_date', 'pre_session_notes', 'post_session_notes', 'market_notes'])]
final class DailyNote extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'note_date' => 'date',
        ];
    }
}
