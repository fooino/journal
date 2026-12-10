<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

final class DatabaseSeeder extends Seeder
{
    /**
     * Seed the single user and the default instrument library.
     */
    public function run(): void
    {
        $this->call(class: [
            UserSeeder::class,
            SymbolSeeder::class,
            EmotionSeeder::class,
        ]);
    }
}
