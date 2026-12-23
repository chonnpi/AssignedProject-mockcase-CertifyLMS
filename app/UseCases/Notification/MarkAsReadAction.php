<?php

declare(strict_types=1);

namespace App\UseCases\Notification;

use Illuminate\Notifications\DatabaseNotification;

/**
 * 指定された通知を既読化し、遷移先URL（action_url、未設定時は通知詳細ページ）を返すユースケース。
 */
final class MarkAsReadAction
{
    public function __invoke(DatabaseNotification $notification): string
    {
        $notification->markAsRead();

        $data = is_array($notification->data) ? $notification->data : [];

        return $data['action_url'] ?? route('notifications.show', $notification);
    }
}
