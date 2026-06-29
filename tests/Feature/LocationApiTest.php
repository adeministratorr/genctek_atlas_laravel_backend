<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\School;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_districts_can_be_filtered_by_city(): void
    {
        District::create([
            'plate_code' => '42',
            'city' => 'Konya',
            'name' => 'SELÇUKLU',
            'school_count' => 75,
        ]);
        District::create([
            'plate_code' => '06',
            'city' => 'Ankara',
            'name' => 'ÇANKAYA',
            'school_count' => 120,
        ]);

        $this->getJson('/api/locations/districts?city=Konya')
            ->assertOk()
            ->assertJsonFragment(['ad' => 'SELÇUKLU', 'okulSayisi' => 75])
            ->assertJsonMissing(['ad' => 'ÇANKAYA']);
    }

    public function test_schools_can_be_filtered_by_city_district_and_search(): void
    {
        School::create([
            'external_id' => 'school-42-selcuklu-1',
            'plate_code' => '42',
            'city' => 'Konya',
            'district' => 'SELÇUKLU',
            'name' => 'Selçuklu Bilim Lisesi',
        ]);
        School::create([
            'external_id' => 'school-42-meram-1',
            'plate_code' => '42',
            'city' => 'Konya',
            'district' => 'MERAM',
            'name' => 'Meram Anadolu Lisesi',
        ]);

        $this->getJson('/api/locations/schools?city=Konya&district=SEL%C3%87UKLU&search=Bilim')
            ->assertOk()
            ->assertJsonFragment(['ad' => 'Selçuklu Bilim Lisesi'])
            ->assertJsonMissing(['ad' => 'Meram Anadolu Lisesi']);
    }
}
