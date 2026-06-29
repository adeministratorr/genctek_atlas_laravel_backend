<?php

namespace App\Http\Controllers\Api;

use App\Models\District;
use App\Models\School;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocationController extends ApiController
{
    public function districts(Request $request): JsonResponse
    {
        $query = District::query()->orderBy('city')->orderBy('name');

        $query->when($request->query('city'), fn ($q, $city) => $q->where('city', $city));
        $query->when($request->query('search'), function ($q, $search): void {
            $q->where('name', 'like', "%{$search}%");
        });

        return $this->data($this->apiCollection($query->get()));
    }

    public function schools(Request $request): JsonResponse
    {
        $limit = min(max((int) $request->query('limit', 80), 1), 200);
        $query = School::query()
            ->orderBy('city')
            ->orderBy('district')
            ->orderBy('name');

        $query->when($request->query('city'), fn ($q, $city) => $q->where('city', $city));
        $query->when($request->query('district'), fn ($q, $district) => $q->where('district', $district));
        $query->when($request->query('search'), function ($q, $search): void {
            $q->where('name', 'like', "%{$search}%");
        });

        return $this->data($this->apiCollection($query->limit($limit)->get()));
    }
}
