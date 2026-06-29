<?php

namespace App\Http\Controllers\Api;

use App\Models\Event;
use App\Models\EventApplication;
use App\Models\Project;
use App\Models\StudyGroup;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends ApiController
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        $summary = match ($user->role) {
            User::ROLE_ADMIN => $this->adminSummary(),
            User::ROLE_COORDINATOR, User::ROLE_COMMISSION => $this->citySummary($user),
            User::ROLE_PRINCIPAL => $this->schoolSummary($user),
            User::ROLE_TEACHER => $this->teacherSummary($user),
            default => $this->studentSummary($user),
        };

        return $this->data([
            'role' => $user->role,
            'user' => $user->toApiArray(),
            'summary' => $summary,
        ]);
    }

    private function adminSummary(): array
    {
        return [
            'users' => User::count(),
            'pendingUsers' => User::where('is_approved', false)->whereNotIn('role', [User::ROLE_ADMIN, User::ROLE_COORDINATOR, User::ROLE_COMMISSION])->count(),
            'events' => Event::count(),
            'pendingEvents' => Event::where('is_approved', false)->whereNull('rejected_at')->count(),
            'projects' => Project::count(),
            'pendingProjects' => Project::where('is_approved', false)->whereNull('rejected_at')->count(),
            'applications' => EventApplication::count(),
            'groups' => StudyGroup::count(),
        ];
    }

    private function citySummary(User $user): array
    {
        return [
            'city' => $user->city,
            'events' => Event::where('city', $user->city)->count(),
            'pendingEvents' => Event::where('city', $user->city)->where('is_approved', false)->whereNull('rejected_at')->count(),
            'groups' => StudyGroup::where('city', $user->city)->count(),
            'students' => User::where('city', $user->city)->where('role', User::ROLE_STUDENT)->count(),
        ];
    }

    private function schoolSummary(User $user): array
    {
        return [
            'schoolId' => $user->school_id,
            'students' => User::where('school_id', $user->school_id)->where('role', User::ROLE_STUDENT)->count(),
            'teachers' => User::where('school_id', $user->school_id)->where('role', User::ROLE_TEACHER)->count(),
            'groups' => StudyGroup::where('school_id', $user->school_id)->count(),
        ];
    }

    private function teacherSummary(User $user): array
    {
        return [
            'students' => User::where('student_profile->teacherId', (string) $user->id)->count(),
            'applications' => EventApplication::where('teacher_id', $user->id)->count(),
            'groups' => StudyGroup::where('creator_id', $user->id)->orWhereHas('members', fn ($q) => $q->whereKey($user->id))->count(),
        ];
    }

    private function studentSummary(User $user): array
    {
        return [
            'xp' => $user->xp,
            'badges' => $user->badges ?: [],
            'projects' => Project::where('user_id', $user->id)->count(),
            'groups' => $user->groups()->count(),
            'notifications' => $user->notifications()->whereNull('read_at')->count(),
        ];
    }
}
