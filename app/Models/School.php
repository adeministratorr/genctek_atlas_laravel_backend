<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class School extends Model
{
    protected $fillable = [
        'external_id',
        'plate_code',
        'city',
        'district',
        'name',
        'website',
        'latitude',
        'longitude',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function toApiArray(): array
    {
        return [
            'id' => $this->external_id,
            'dbId' => $this->id,
            'plaka' => $this->plate_code,
            'il' => $this->city,
            'ilce' => $this->district,
            'ad' => $this->name,
            'website' => $this->website,
            'enlem' => $this->latitude,
            'boylam' => $this->longitude,
        ];
    }
}
