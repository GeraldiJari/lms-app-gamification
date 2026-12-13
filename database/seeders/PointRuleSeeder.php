<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\PointRule;

class PointRuleSeeder extends Seeder
{
    public function run(): void
    {
        $rules = [
            [
                'key' => 'material_completed',
                'name' => 'Menyelesaikan Materi',
                'description' => 'Reward saat siswa menyelesaikan materi.',
                'points' => 5,
                'is_active' => true,
            ],
            [
                'key' => 'assignment_submitted',
                'name' => 'Mengumpulkan Tugas',
                'description' => 'Reward saat siswa pertama kali mengumpulkan tugas.',
                'points' => 10,
                'is_active' => true,
            ],
            [
                'key' => 'quiz_completed',
                'name' => 'Menyelesaikan Kuis',
                'description' => 'Reward saat siswa menyelesaikan kuis.',
                'points' => 10,
                'is_active' => true,
            ],
        ];

        foreach ($rules as $rule) {
            PointRule::updateOrCreate(
                ['key' => $rule['key']],
                $rule
            );
        }
    }
}
