<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // The well-known test login (test@example.com / "password") exists
        // only on a developer's machine — never seeded into staging or
        // production, where it would be a live account anyone can guess.
        if (app()->environment('local', 'testing')) {
            User::factory()->create([
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);
        }

        $this->call([
            CategorySeeder::class,
            IndustrySeeder::class,
            LocationSeeder::class,
            CmsPageSeeder::class,
            FaqSeeder::class,
        ]);
    }
}
