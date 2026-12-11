<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Emotion;
use Illuminate\Database\Seeder;

final class EmotionSeeder extends Seeder
{
    /**
     * Seed the shared emotion vocabulary.
     */
    public function run(): void
    {
        $emotions = [
            'calm'          => '#64d2ff',
            'confident'     => '#30d158',
            'focused'       => '#ffd60a',
            'neutral'       => '#8c8c96',
            'excited'       => '#ff8a2b',
            'anxious'       => '#ff9f0a',
            'fearful'       => '#bf5af2',
            'greedy'        => '#ff6b00',
            'angry'         => '#ff453a',
            'impatient'     => '#ff9f0a',
            'bored'         => '#5b5b64',
            'tired'         => '#5b5b64',
            'revengeful'    => '#ff453a',
            'fomo'          => '#ff6b00',
            'hesitant'      => '#a35a45',
            'overconfident' => '#ffd60a',
            'relieved'      => '#30d158',
            'satisfied'     => '#30d158',
            'proud'         => '#64d2ff',
            'frustrated'    => '#ff453a',
            'disappointed'  => '#a35a45',
            'regretful'     => '#bf5af2',
            'guilty'        => '#bf5af2',
        ];

        foreach ($emotions as $name => $color) {
            Emotion::query()->updateOrCreate(
                attributes: ['name' => $name],
                values: ['color' => $color, 'is_active' => true],
            );
        }
    }
}
