<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use App\Models\StatusCategory;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach ([
            ['name' => 'Azkar', 'slug' => 'azkar'],
            ['name' => 'Quran', 'slug' => 'quran'],
            ['name' => 'Hadith', 'slug' => 'hadith'],
            ['name' => 'Duaa', 'slug' => 'duaa'],
            ['name' => 'Friday', 'slug' => 'friday'],
            ['name' => 'Ramadan', 'slug' => 'ramadan'],
        ] as $category) {
            StatusCategory::query()->updateOrCreate(
                ['slug' => $category['slug']],
                ['name' => $category['name'], 'is_active' => true]
            );
        }

        // \App\Models\User::factory()->create([
        //     'name' => 'Test User',
        //     'email' => 'test@example.com',
        // ]);
    }
}
