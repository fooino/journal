<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 *                   Legacy internal model name; the table and column names are retained.
 * @property CarbonImmutable $journal_date
 * @property string|null $pre_session_notes
 * @property string|null $post_session_notes
 * @property string|null $market_notes
 */
#[Fillable(['journal_date', 'pre_session_notes', 'post_session_notes', 'market_notes'])]
final class DailyJournal extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'journal_date' => 'date',
        ];
    }
}
