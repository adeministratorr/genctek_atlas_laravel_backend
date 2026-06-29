<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class District extends Model
{
    protected $fillable = [
        'plate_code',
        'city',
        'name',
        'school_count',
    ];

    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'plaka' => $this->plate_code,
            'il' => $this->city,
            'ad' => $this->name,
            'okulSayisi' => $this->school_count,
        ];
    }
}
