<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\StudyGroup;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;

abstract class ApiController extends Controller
{
    protected function data(mixed $data = [], int $status = 200): JsonResponse
    {
        return response()->json(['data' => $data], $status);
    }

    protected function message(string $message, int $status = 200, array $extra = []): JsonResponse
    {
        return response()->json(['message' => $message] + $extra, $status);
    }

    protected function apiCollection(Collection|\Illuminate\Support\Collection $items): array
    {
        return $items->map(fn ($item) => method_exists($item, 'toApiArray') ? $item->toApiArray() : $item)->values()->all();
    }

    protected function canViewGroup(User $user, StudyGroup $group): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($group->creator_id === $user->id || $group->hasMember($user)) {
            return true;
        }

        if ($user->hasAnyRole([User::ROLE_COORDINATOR, User::ROLE_COMMISSION])) {
            return $group->city === null || $group->city === '' || $group->city === $user->city;
        }

        if ($user->hasAnyRole([User::ROLE_TEACHER, User::ROLE_PRINCIPAL])) {
            return $group->school_id !== null && $group->school_id === $user->school_id;
        }

        return false;
    }

    protected function canManageGroup(User $user, StudyGroup $group): bool
    {
        if ($user->isAdmin() || $group->creator_id === $user->id) {
            return true;
        }

        return $user->hasAnyRole([User::ROLE_TEACHER, User::ROLE_PRINCIPAL, User::ROLE_COORDINATOR, User::ROLE_COMMISSION])
            && $this->canViewGroup($user, $group);
    }

    protected function notifyUser(int $userId, string $title, string $content, string $type = 'info', ?string $link = null): Notification
    {
        return Notification::create([
            'user_id' => $userId,
            'title' => $title,
            'content' => $content,
            'type' => $type,
            'link' => $link,
        ]);
    }

    protected function awardXp(int $userId, int $xp, ?string $badge = null): void
    {
        $user = User::find($userId);
        if (! $user) {
            return;
        }

        $badges = $user->badges ?: [];
        if ($badge && ! in_array($badge, $badges, true)) {
            $badges[] = $badge;
        }

        $user->forceFill([
            'xp' => $user->xp + $xp,
            'badges' => $badges,
        ])->save();
    }

    protected function sanitizeRichText(?string $html): ?string
    {
        if ($html === null) {
            return null;
        }

        $html = preg_replace('/<(script|style)\b[^>]*>.*?<\/\1>/is', '', $html) ?? $html;
        $clean = strip_tags($html, '<p><br><strong><b><em><i><u><ul><ol><li><blockquote><h2><h3><a>');
        $clean = preg_replace('/\s+on[a-z]+\s*=\s*(".*?"|\'.*?\'|[^\s>]+)/i', '', $clean) ?? $clean;
        $clean = preg_replace('/\s+(style|class|id)\s*=\s*(".*?"|\'.*?\'|[^\s>]+)/i', '', $clean) ?? $clean;
        $clean = preg_replace_callback('/<a\b([^>]*)>/i', function (array $matches): string {
            $attributes = $matches[1] ?? '';
            $href = null;

            if (preg_match('/href\s*=\s*(["\'])(.*?)\1/i', $attributes, $quotedMatch)) {
                $href = $quotedMatch[2];
            } elseif (preg_match('/href\s*=\s*([^\s>]+)/i', $attributes, $plainMatch)) {
                $href = $plainMatch[1];
            }

            if (! $href) {
                return '<a>';
            }

            $href = html_entity_decode($href, ENT_QUOTES, 'UTF-8');
            if (! preg_match('/^(https?:|mailto:)/i', $href)) {
                return '<a>';
            }

            $safeHref = htmlspecialchars($href, ENT_QUOTES, 'UTF-8');

            return '<a href="'.$safeHref.'" target="_blank" rel="noopener noreferrer">';
        }, $clean) ?? $clean;

        $clean = preg_replace_callback(
            '/<\s*(\/?)(p|br|strong|b|em|i|u|ul|ol|li|blockquote|h2|h3)\b[^>]*>/i',
            fn (array $matches): string => '<'.($matches[1] ? '/' : '').strtolower($matches[2]).'>',
            $clean
        ) ?? $clean;

        return trim($clean);
    }
}
