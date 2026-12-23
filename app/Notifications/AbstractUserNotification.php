<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Notifications\Notification;

/**
 * 受講生・コーチ向け業務通知の基底クラス（アプリ内 DB + メール同期配信）。
 *
 * 配信対象制御:
 * - 管理者（admin）は本 MVP の通知対象外
 * - 招待中（invited）・退会済（withdrawn）ユーザーへは送信しない（in_progress / graduated のみ）
 */
abstract class AbstractUserNotification extends Notification
{
    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        if (! $this->isEligibleRecipient($notifiable)) {
            return [];
        }

        return ['database', 'mail'];
    }

    protected function isEligibleRecipient(object $notifiable): bool
    {
        if (! $notifiable instanceof User) {
            return false;
        }

        if (! in_array($notifiable->role, [UserRole::Student, UserRole::Coach], true)) {
            return false;
        }

        return in_array($notifiable->status, [UserStatus::InProgress, UserStatus::Graduated], true);
    }
}
