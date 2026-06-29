<?php

namespace App\Http\Controllers\Api;

use App\Models\GroupTask;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GroupTaskController extends ApiController
{
    public function update(Request $request, GroupTask $task): JsonResponse
    {
        $task->load('group.members');
        $user = $request->user();
        abort_unless($this->canViewGroup($user, $task->group), 403);

        $data = $request->validate([
            'status' => ['sometimes', 'in:todo,doing,done'],
            'title' => ['sometimes', 'string', 'max:180'],
            'description' => ['sometimes', 'nullable', 'string', 'max:4000'],
            'priority' => ['sometimes', 'in:low,medium,high'],
            'dueDate' => ['sometimes', 'nullable', 'date'],
            'assignedTo' => ['sometimes', 'array'],
            'assignedTo.*' => ['integer', 'exists:users,id'],
            'xpReward' => ['sometimes', 'integer', 'min:0', 'max:1000'],
        ]);

        $onlyStatus = count(array_diff(array_keys($data), ['status'])) === 0;
        if (! $onlyStatus) {
            abort_unless($this->canManageGroup($user, $task->group), 403);
        }

        if ($onlyStatus && $user->role === User::ROLE_STUDENT) {
            $assigned = array_map('intval', $task->assigned_to ?: []);
            abort_unless(in_array($user->id, $assigned, true) || empty($assigned), 403);
        }

        $oldStatus = $task->status;
        $task->fill([
            'title' => $data['title'] ?? $task->title,
            'description' => array_key_exists('description', $data) ? $data['description'] : $task->description,
            'priority' => $data['priority'] ?? $task->priority,
            'due_date' => array_key_exists('dueDate', $data) ? $data['dueDate'] : $task->due_date,
            'assigned_to' => $data['assignedTo'] ?? $task->assigned_to,
            'xp_reward' => $data['xpReward'] ?? $task->xp_reward,
            'status' => $data['status'] ?? $task->status,
        ]);

        if (($data['status'] ?? null) === 'done' && $oldStatus !== 'done') {
            $task->completed_at = now();
        }

        $task->save();

        if ($task->status === 'done' && $oldStatus !== 'done') {
            $assignees = $task->assigned_to ?: [$user->id];
            foreach ($assignees as $userId) {
                $this->awardXp((int) $userId, $task->xp_reward, 'Gorev Tamamlayici');
            }
        }

        return $this->data($task->toApiArray());
    }
}
