<?php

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
            'calm'          => ['emoji' => '😌', 'color' => '#64d2ff'],
            'confident'     => ['emoji' => '😎', 'color' => '#30d158'],
            'focused'       => ['emoji' => '🎯', 'color' => '#ffd60a'],
            'neutral'       => ['emoji' => '😐', 'color' => '#8c8c96'],
            'excited'       => ['emoji' => '🤩', 'color' => '#ff8a2b'],
            'anxious'       => ['emoji' => '😰', 'color' => '#ff9f0a'],
            'fearful'       => ['emoji' => '😨', 'color' => '#bf5af2'],
            'greedy'        => ['emoji' => '🤑', 'color' => '#ff6b00'],
            'angry'         => ['emoji' => '😡', 'color' => '#ff453a'],
            'impatient'     => ['emoji' => '😤', 'color' => '#ff9f0a'],
            'bored'         => ['emoji' => '😒', 'color' => '#5b5b64'],
            'tired'         => ['emoji' => '😴', 'color' => '#5b5b64'],
            'revengeful'    => ['emoji' => '😠', 'color' => '#ff453a'],
            'fomo'          => ['emoji' => '😱', 'color' => '#ff6b00'],
            'hesitant'      => ['emoji' => '🤔', 'color' => '#a35a45'],
            'overconfident' => ['emoji' => '😏', 'color' => '#ffd60a'],
            'relieved'      => ['emoji' => '😮‍💨', 'color' => '#30d158'],
            'satisfied'     => ['emoji' => '😊', 'color' => '#30d158'],
            'proud'         => ['emoji' => '🥹', 'color' => '#64d2ff'],
            'frustrated'    => ['emoji' => '😖', 'color' => '#ff453a'],
            'disappointed'  => ['emoji' => '😞', 'color' => '#a35a45'],
            'regretful'     => ['emoji' => '😔', 'color' => '#bf5af2'],
            'guilty'        => ['emoji' => '😬', 'color' => '#bf5af2'],
        ];

        foreach ($emotions as $name => $attributes) {
            Emotion::query()->updateOrCreate(
                attributes: ['name' => $name],
                values: [...$attributes, 'is_active' => true],
            );
        }
    }
}
