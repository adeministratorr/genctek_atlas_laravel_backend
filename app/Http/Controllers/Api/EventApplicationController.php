<?php

namespace App\Http\Controllers\Api;

use App\Models\Event;
use App\Models\EventApplication;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EventApplicationController extends ApiController
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'etkinlikId' => ['required', 'integer', 'exists:events,id'],
            'ogretmenId' => ['nullable'],
            'ogretmenBilgi' => ['required', 'array'],
            'ogretmenBilgi.adSoyad' => ['required', 'string', 'max:140'],
            'ogretmenBilgi.eposta' => ['required', 'email', 'max:255'],
            'ogretmenBilgi.telefon' => ['required', 'string', 'max:40'],
            'ogretmenBilgi.il' => ['required', 'string', 'max:80'],
            'ogretmenBilgi.ilce' => ['nullable', 'string', 'max:120'],
            'ogretmenBilgi.okul' => ['required', 'string', 'max:255'],
            'ogrenciler' => ['required', 'array', 'min:1'],
            'ogrenciler.*.adSoyad' => ['required', 'string', 'max:140'],
            'ogrenciler.*.sinifSeviyesi' => ['required', Rule::in(['5', '6', '7', '8', '9', '10', '11', '12'])],
            'ogrenciler.*.veliTelefon' => ['required', 'string', 'max:40'],
        ]);

        $event = Event::findOrFail($data['etkinlikId']);
        abort_unless($event->isApplicationOpen(), 403, 'Bu etkinlik basvuruya acik degil.');

        $rules = $event->application_rules ?: [];
        $teacherInfo = $data['ogretmenBilgi'];

        if (($rules['ilKisitlama'] ?? false) && $teacherInfo['il'] !== $event->city) {
            abort(422, 'Bu etkinlige sadece etkinlik ilinden basvuru yapilabilir.');
        }

        if (($rules['ilceKisitlama'] ?? false) && ($teacherInfo['ilce'] ?? null) !== $event->district) {
            abort(422, 'Bu etkinlige sadece etkinlik ilcesinden basvuru yapilabilir.');
        }

        if ($event->student_limit) {
            $approvedCount = $event->applications()->where('is_approved', true)->get()
                ->sum(fn (EventApplication $application) => count($application->students ?: []));
            abort_if($approvedCount + count($data['ogrenciler']) > $event->student_limit, 422, 'Kontenjan yetersiz.');
        }

        $application = EventApplication::create([
            'event_id' => $event->id,
            'teacher_id' => is_numeric($data['ogretmenId'] ?? null) ? (int) $data['ogretmenId'] : null,
            'teacher_info' => $teacherInfo,
            'students' => $data['ogrenciler'],
            'is_approved' => false,
        ]);

        return $this->data($application->toApiArray(), 201);
    }
}
