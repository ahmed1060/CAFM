<?php

namespace App\Support\Audit;

use App\Enums\SystemLogAction;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Events\NotificationEvent;
use App\Models\SystemLog;
use App\Models\User;

/**
 * The three things the super admins hear about at once (decision A4): a role's permissions changed,
 * someone was made super admin or admin, and an account was locked after wrong passwords. No more
 * than these: more alerts stop being read.
 */
class AuditAlerts
{
    public static function about(SystemLog $log): void
    {
        $text = self::text($log);
        if ($text === null) {
            return;
        }

        $sender = User::withTrashed()->find($log->actor_id ?? User::systemAccountId());
        $about = $log->subject_type === User::class ? User::find($log->subject_id) : null;
        User::query()
            ->role(UserRoleEnum::SUPER_ADMIN)
            ->where('status', UserStatusEnum::ACTIVE)
            ->where('is_system', false)
            // Whoever did it knows.
            ->when($log->actor_id, fn ($query, $actor) => $query->whereKeyNot($actor))
            ->each(fn (User $admin) => event(new NotificationEvent(
                receiver: $admin,
                sender: $sender,
                title: $text['title'],
                content: $text['content'],
                reference: $about,
            )));
    }

    /** @return array{title: array{en: string, ar: string}, content: array{en: string, ar: string}}|null */
    private static function text(SystemLog $log): ?array
    {
        // Roles and people have one name; other records may have one in each language, and none of them raises an alert.
        $name = $log->metadata['name'] ?? '';
        if (! is_string($name)) {
            return null;
        }

        // Without a person behind it, it is the installation setting up its roles and first accounts.
        if ($log->action === SystemLogAction::ROLE_PERMISSIONS_CHANGED && $log->actor_id !== null) {
            $added = count($log->new_values['permissions'] ?? []);
            $removed = count($log->old_values['permissions'] ?? []);

            return self::words('role_permissions', ['added' => $added, 'removed' => $removed], ['role' => $name]);
        }

        $high = array_values(array_intersect((array) ($log->new_values['roles'] ?? []), [UserRoleEnum::SUPER_ADMIN, UserRoleEnum::ADMIN]));
        if ($log->action === SystemLogAction::LINKS_CHANGED && $log->subject_type === User::class && $log->actor_id !== null && $high !== []) {
            return self::words('high_role', ['name' => $name], ['role' => $high[0]]);
        }

        // An address nobody has is a guess, not an account.
        if ($log->action === SystemLogAction::SIGN_IN_LOCKED && $log->subject_id !== null) {
            return self::words('locked', ['name' => $name]);
        }

        return null;
    }

    /**
     * @param  array<string, string|int>  $values
     * @param  array<string, string>  $roles  written in the reader's language
     */
    private static function words(string $key, array $values, array $roles = []): array
    {
        $words = [];
        foreach (['en', 'ar'] as $language) {
            $named = array_map(fn (string $role) => trans()->has("audit.roles.$role", $language) ? __("audit.roles.$role", [], $language) : $role, $roles);
            foreach (['title', 'content'] as $part) {
                $words[$part][$language] = __("audit.alerts.$key.$part", [...$values, ...$named], $language);
            }
        }

        return $words;
    }
}
