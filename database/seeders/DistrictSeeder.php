<?php

namespace Database\Seeders;

use App\Models\District;
use Illuminate\Database\Seeder;

class DistrictSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/districts.json');
        if (! file_exists($path)) {
            return;
        }

        $districts = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        foreach ($districts as $district) {
            District::updateOrCreate(
                [
                    'city' => $district['city'],
                    'name' => $district['district'],
                ],
                [
                    'plate_code' => $district['plateCode'],
                    'school_count' => (int) ($district['schoolCount'] ?? 0),
                ],
            );
        }
    }
}
