<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\DocumentActivityNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class DocumentNotificationService
{
    /**
     * @param  array<int, User>  $recipients
     */
    public function send(array $recipients, User $actor, string $title, string $message, string $url): void
    {
        $recipients = collect($recipients)
            ->filter(fn (User $user) => $user->is_active && (int) $user->id !== (int) $actor->id)
            ->unique('id')
            ->all();

        if ($recipients !== []) {
            Notification::send($recipients, new DocumentActivityNotification($title, $message, $url));
        }
    }

    /**
     * @param  array<int, UserRole>  $roles
     */
    public function notifyRoles(array $roles, User $actor, string $title, string $message, string $url): void
    {
        $recipients = User::query()->where('is_active', true)
            ->whereIn('role', array_map(fn (UserRole $role) => $role->value, $roles))
            ->get();

        $this->send($recipients->all(), $actor, $title, $message, $url);
    }

    /**
     * @return array<int, User>
     */
    public function mentionedUsers(string $body): array
    {
        preg_match_all('/@([\p{L}\p{N}._-]{2,80})/u', $body, $matches);
        $handles = collect($matches[1] ?? [])->map(fn (string $handle) => Str::slug($handle))->unique();
        if ($handles->isEmpty()) {
            return [];
        }

        return User::query()->where('is_active', true)->get()
            ->filter(fn (User $user) => $handles->contains(Str::slug($user->name)) || $handles->contains(Str::slug($user->email)))
            ->values()
            ->all();
    }
}
