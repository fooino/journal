<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

final class UserSeeder extends Seeder
{
    /**
     * Create the single user allowed to sign in to Taursa.
     */
    public function run(): void
    {
        $user = User::query()->firstOrNew(['email' => 'sajadsholidev@gmail.com']);

        $user->forceFill([
            'name'              => 'Sajad',
            'email'             => 'sajadsholidev@gmail.com',
            'password'          => Hash::make('Sajad!123'),
            'email_verified_at' => now(),
        ]);

        $user->save();
    }
}
