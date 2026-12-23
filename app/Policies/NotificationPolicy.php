<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;

/**
 * アプリ内通知（DatabaseNotification）の認可ルール。
 * 本人宛の通知のみ閲覧・既読化を許可する。
 */
class NotificationPolicy
{
    public function view(User $auth, DatabaseNotification $notification): bool
    {
        return $notification->notifiable_type === $auth->getMorphClass()
            && (string) $notification->notifiable_id === (string) $auth->id;
    }

    public function markAsRead(User $auth, DatabaseNotification $notification): bool
    {
        return $this->view($auth, $notification);
    }
}
