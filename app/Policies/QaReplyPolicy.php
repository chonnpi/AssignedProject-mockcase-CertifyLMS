<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\QaReply;
use App\Models\QaThread;
use App\Models\User;

/**
 * 質問スレッドへの回答(QaReply)の認可ルール。
 *
 * - create: 対象スレッドを閲覧可能な受講生・コーチのみ(管理者は回答不可)
 * - update: 回答投稿者本人のみ(かつ親スレッドが現在も閲覧可能であること)
 * - delete: 管理者は常に削除可 / 回答投稿者本人は親スレッドが現在も閲覧可能なとき削除可
 */
class QaReplyPolicy
{
    public function create(User $auth, QaThread $thread): bool
    {
        if (! in_array($auth->role, [UserRole::Student, UserRole::Coach], true)) {
            return false;
        }

        return $auth->can('view', $thread);
    }

    public function update(User $auth, QaReply $reply): bool
    {
        if (! in_array($auth->role, [UserRole::Student, UserRole::Coach], true)) {
            return false;
        }

        $thread = $reply->thread;
        if ($thread === null || ! $auth->can('view', $thread)) {
            return false;
        }

        return $reply->user_id === $auth->id;
    }

    public function delete(User $auth, QaReply $reply): bool
    {
        if ($auth->role === UserRole::Admin) {
            return true;
        }

        return $this->update($auth, $reply);
    }
}
