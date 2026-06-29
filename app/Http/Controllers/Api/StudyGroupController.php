<?php

namespace App\Http\Controllers\Api;

use App\Models\GroupAnnouncement;
use App\Models\GroupTask;
use App\Models\StudyGroup;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class StudyGroupController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = StudyGroup::query()->with('members')->latest();

        if ($user->isAdmin()) {
            // Admin sees all groups.
        } elseif ($user->hasAnyRole([User::ROLE_COORDINATOR, User::ROLE_COMMISSION])) {
            $query->where('city', $user->city);
        } elseif ($user->hasAnyRole([User::ROLE_TEACHER, User::ROLE_PRINCIPAL])) {
            $query->where(function ($q) use ($user): void {
                $q->where('school_id', $user->school_id)
                    ->orWhere('creator_id', $user->id)
                    ->orWhereHas('members', fn ($memberQuery) => $memberQuery->whereKey($user->id));
            });
        } else {
            $query->whereHas('members', fn ($memberQuery) => $memberQuery->whereKey($user->id));
        }

        return $this->data($this->apiCollection($query->get()));
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_if($user->role === User::ROLE_STUDENT, 403, 'Ogrenciler calisma grubu olusturamaz.');

        $data = $request->validate([
            'ad' => ['required', 'string', 'max:160'],
            'aciklama' => ['nullable', 'string', 'max:2000'],
            'tema' => ['nullable', 'string', 'max:120'],
        ]);

        do {
            $code = strtoupper(Str::random(6));
        } while (StudyGroup::where('invite_code', $code)->exists());

        $group = StudyGroup::create([
            'title' => $data['ad'],
            'description' => $data['aciklama'] ?? null,
            'theme' => $data['tema'] ?? null,
            'city' => $user->city,
            'district' => $user->district,
            'school_id' => $user->school_id,
            'creator_id' => $user->id,
            'invite_code' => $code,
        ]);

        $group->members()->attach($user->id);
        $this->awardXp($user->id, 25, 'Ekip Oyuncusu');

        return $this->data($group->load('members')->toApiArray(), 201);
    }

    public function join(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required_without:groupId', 'string', 'max:16'],
            'groupId' => ['required_without:code', 'integer', 'exists:study_groups,id'],
        ]);

        $group = isset($data['groupId'])
            ? StudyGroup::findOrFail($data['groupId'])
            : StudyGroup::where('invite_code', strtoupper($data['code']))->first();

        abort_unless($group, 404, 'Grup bulunamadi.');

        if (! $group->hasMember($request->user())) {
            $group->members()->attach($request->user()->id);
            $this->awardXp($request->user()->id, 25, 'Ekip Oyuncusu');
        }

        return $this->data($group->load('members')->toApiArray());
    }

    public function show(Request $request, StudyGroup $group): JsonResponse
    {
        abort_unless($this->canViewGroup($request->user(), $group), 403);

        return $this->data($group->load(['members', 'announcements.author', 'tasks'])->toApiArray(true));
    }

    public function createAnnouncement(Request $request, StudyGroup $group): JsonResponse
    {
        abort_unless($this->canManageGroup($request->user(), $group), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'content' => ['required', 'string', 'max:4000'],
        ]);

        $announcement = GroupAnnouncement::create([
            'study_group_id' => $group->id,
            'author_id' => $request->user()->id,
            'title' => $data['title'],
            'content' => $data['content'],
            'is_pinned' => false,
        ]);

        $group->members()->whereKeyNot($request->user()->id)->get()->each(function (User $member) use ($group, $announcement): void {
            $this->notifyUser($member->id, 'Yeni Grup Duyurusu', '"'.$group->title.'" grubunda yeni duyuru: '.$announcement->title, 'group', 'groups');
        });

        return $this->data($announcement->load('author')->toApiArray(), 201);
    }

    public function createTask(Request $request, StudyGroup $group): JsonResponse
    {
        abort_unless($this->canManageGroup($request->user(), $group), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:4000'],
            'priority' => ['nullable', 'in:low,medium,high'],
            'dueDate' => ['nullable', 'date'],
            'assignedTo' => ['nullable', 'array'],
            'assignedTo.*' => ['integer', 'exists:users,id'],
            'xpReward' => ['nullable', 'integer', 'min:0', 'max:1000'],
        ]);

        $task = GroupTask::create([
            'study_group_id' => $group->id,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'status' => 'todo',
            'priority' => $data['priority'] ?? 'medium',
            'due_date' => $data['dueDate'] ?? null,
            'assigned_to' => $data['assignedTo'] ?? [],
            'xp_reward' => $data['xpReward'] ?? 50,
        ]);

        foreach ($task->assigned_to ?: [] as $userId) {
            $this->notifyUser((int) $userId, 'Yeni Gorev', 'Size yeni bir grup gorevi atandi.', 'task', 'groups');
        }

        return $this->data($task->toApiArray(), 201);
    }
}
