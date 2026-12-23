<?php

declare(strict_types=1);

namespace App\UseCases\Notification;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Notifications\DatabaseNotification;

/**
 * 認証ユーザー宛の通知一覧（全件 / 未読のみタブ切替・ページネーション）と未読件数を取得するユースケース。
 */
final class IndexAction
{
    /**
     * @return array{notifications: LengthAwarePaginator<int, DatabaseNotification>, unreadCount: int}
     */
    public function __invoke(User $user, string $tab = 'all'): array
    {
        $query = $user->notifications()->latest();

        if ($tab === 'unread') {
            $query->whereNull('read_at');
        }

        return [
            'notifications' => $query->paginate(20)->withQueryString(),
            'unreadCount' => $user->unreadNotifications()->count(),
        ];
    }
}
