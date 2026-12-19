<?php

namespace Database\Seeders;

use App\Models\Space;
use Illuminate\Database\Seeder;

class SpaceSeeder extends Seeder
{
    /**
     * Seed the default 5 spaces with distinct Dark Mode accent colors.
     */
    public function run(): void
    {
        $spaces = [
            [
                'name' => 'Stynero',
                'slug' => 'stynero',
                'color_code' => '#6366F1',
                'icon' => 'briefcase',
                'description' => 'Stynero brand, projects, partners, and infrastructure.',
                'is_active' => true,
            ],
            [
                'name' => 'Cancer Guide BD',
                'slug' => 'cancer-guide-bd',
                'color_code' => '#EC4899',
                'icon' => 'heart-pulse',
                'description' => 'Cancer Guide BD platform, resources, and team records.',
                'is_active' => true,
            ],
            [
                'name' => 'Merits Eye',
                'slug' => 'merits-eye',
                'color_code' => '#06B6D4',
                'icon' => 'eye',
                'description' => 'Merits Eye operations, links, and credentials.',
                'is_active' => true,
            ],
            [
                'name' => 'ISSL',
                'slug' => 'issl',
                'color_code' => '#10B981',
                'icon' => 'building-2',
                'description' => 'ISSL projects, partner profiles, and server access.',
                'is_active' => true,
            ],
            [
                'name' => 'Courses',
                'slug' => 'courses',
                'color_code' => '#F59E0B',
                'icon' => 'graduation-cap',
                'description' => 'Personal learning courses, syllabi, logins, and certificates.',
                'is_active' => true,
            ],
        ];

        foreach ($spaces as $space) {
            Space::updateOrCreate(
                ['slug' => $space['slug']],
                $space,
            );
        }
    }
}
