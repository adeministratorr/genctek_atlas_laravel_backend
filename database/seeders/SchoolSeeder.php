<?php

namespace Database\Seeders;

use App\Models\District;
use App\Models\School;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class SchoolSeeder extends Seeder
{
    public function run(): void
    {
        $directory = database_path('seeders/data/schools');
        if (! is_dir($directory)) {
            return;
        }

        $cityByPlate = District::query()
            ->select(['plate_code', 'city'])
            ->orderBy('id')
            ->get()
            ->pluck('city', 'plate_code');

        School::query()->delete();

        foreach (glob($directory.'/*.json') ?: [] as $path) {
            $plate = basename($path, '.json');
            $city = $cityByPlate[$plate] ?? null;
            if (! $city) {
                continue;
            }

            $districts = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

            foreach ($districts as $district => $schools) {
                foreach (array_values($schools) as $index => $school) {
                    $name = trim((string) ($school['ad'] ?? ''));
                    if ($name === '') {
                        continue;
                    }

                    $externalId = implode('-', [
                        'school',
                        $plate,
                        Str::slug($district),
                        $index,
                    ]);

                    School::updateOrCreate(
                        ['external_id' => $externalId],
                        [
                            'plate_code' => $plate,
                            'city' => $city,
                            'district' => $district,
                            'name' => $name,
                            'website' => $school['website'] ?? null,
                            'latitude' => $school['enlem'] ?? null,
                            'longitude' => $school['boylam'] ?? null,
                        ],
                    );
                }
            }
        }
    }
}
