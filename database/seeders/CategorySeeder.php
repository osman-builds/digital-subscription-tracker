<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Entertainment',    'color' => '#e05a54'],
            ['name' => 'Productivity',     'color' => '#3b82c4'],
            ['name' => 'Music',            'color' => '#c88a2e'],
            ['name' => 'Cloud Storage',    'color' => '#1b9aaa'],
            ['name' => 'Gaming',           'color' => '#df7a57'],
            ['name' => 'News & Reading',   'color' => '#3d9970'],
            ['name' => 'Health & Fitness', 'color' => '#d95370'],
            ['name' => 'Software & Dev',   'color' => '#14967d'],
        ];

        foreach ($categories as $cat) {
            Category::firstOrCreate(['name' => $cat['name']], $cat);
        }
    }
}
