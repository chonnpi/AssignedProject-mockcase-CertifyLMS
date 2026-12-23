<?php

declare(strict_types=1);

namespace App\UseCases\Notification;

use App\Models\User;

/**
 * 認証ユーザー宛の未読通知をすべて一括で既読化するユースケース。
 */
final class MarkAllAsReadAction
{
    public function __invoke(User $user): void
    {
        $user->unreadNotifications()->update(['read_at' => now()]);
    }
}
