<?php

namespace Database\Seeders;

use App\Models\AchievementLevel;
use Illuminate\Database\Seeder;

class AchievementLevelSeeder extends Seeder
{
    public function run(): void
    {
        $levels = [
            ['name' => 'Tanpa Prestasi Tambahan', 'rating_scale' => 0, 'conversion_score' => 0],
            ['name' => 'Tingkat Kecamatan / Sekolah', 'rating_scale' => 1, 'conversion_score' => 20],
            ['name' => 'Tingkat Kabupaten / Kota', 'rating_scale' => 2, 'conversion_score' => 40],
            ['name' => 'Tingkat Provinsi', 'rating_scale' => 3, 'conversion_score' => 60],
            ['name' => 'Tingkat Nasional', 'rating_scale' => 4, 'conversion_score' => 80],
            ['name' => 'Tingkat Internasional', 'rating_scale' => 5, 'conversion_score' => 100],
        ];

        foreach ($levels as $level) {
            AchievementLevel::updateOrCreate(
                ['name' => $level['name']],
                [
                    'rating_scale' => $level['rating_scale'],
                    'conversion_score' => $level['conversion_score'],
                ]
            );
        }
    }
}
