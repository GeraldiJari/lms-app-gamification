<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Badge;

class BadgeSeeder extends Seeder
{
    public function run(): void
    {
        $badges = [
            [
                'name' => 'First Step',
                'description' => 'Mendapatkan 10 poin pertama.',
                'required_points' => 10,
            ],
            [
                'name' => 'Beginner Learner',
                'description' => 'Berhasil mengumpulkan 25 poin.',
                'required_points' => 25,
            ],
            [
                'name' => 'Dedicated Learner',
                'description' => 'Berhasil mengumpulkan 50 poin.',
                'required_points' => 50,
            ],
            [
                'name' => 'Active Learner',
                'description' => 'Berhasil mengumpulkan 100 poin.',
                'required_points' => 100,
            ],
            [
                'name' => 'Excellent Learner',
                'description' => 'Berhasil mengumpulkan 250 poin.',
                'required_points' => 250,
            ],
            [
                'name' => 'Master Learner',
                'description' => 'Berhasil mengumpulkan 500 poin.',
                'required_points' => 500,
            ],
        ];

        foreach ($badges as $badge) {
            Badge::updateOrCreate(
                ['name' => $badge['name']],
                $badge
            );
        }
    }
}
