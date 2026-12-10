<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\CertificationStatus;
use App\Enums\UserRole;
use App\Models\QaThread;
use App\Models\User;

/**
 * 質問スレッド(QaThread)の認可ルール。
 *
 * - viewAny: 受講生 / コーチ / 管理者
 * - view: 管理者 = 全件 / 受講生 = 公開済資格のみ / コーチ = 公開済かつ担当資格のみ
 * - create: 受講生のみ(コーチ・管理者は不可)
 * - update / resolve / unresolve: 投稿者本人のみ(かつ公開済資格のスレッドであること)
 * - delete: 管理者は常に削除可 / 投稿者本人は回答が 0 件のときのみ削除可
 */
class QaThreadPolicy
{
    public function viewAny(User $auth): bool
    {
        return in_array($auth->role, [UserRole::Student, UserRole::Coach, UserRole::Admin], true);
    }

    public function view(User $auth, QaThread $thread): bool
    {
        if ($auth->role === UserRole::Admin) {
            return true;
        }

        if ($thread->certification?->status !== CertificationStatus::Published) {
            return false;
        }

        return match ($auth->role) {
            UserRole::Student => true,
            UserRole::Coach => in_array($thread->certification_id, $auth->coachingCertificationIds(), true),
            default => false,
        };
    }

    public function create(User $auth): bool
    {
        return $auth->role === UserRole::Student;
    }

    public function update(User $auth, QaThread $thread): bool
    {
        return $auth->role === UserRole::Student
            && $thread->user_id === $auth->id
            && $thread->certification?->status === CertificationStatus::Published;
    }

    public function resolve(User $auth, QaThread $thread): bool
    {
        return $this->update($auth, $thread);
    }

    public function unresolve(User $auth, QaThread $thread): bool
    {
        return $this->update($auth, $thread);
    }

    public function delete(User $auth, QaThread $thread): bool
    {
        if ($auth->role === UserRole::Admin) {
            return true;
        }

        if (! $this->update($auth, $thread)) {
            return false;
        }

        $repliesCount = $thread->replies_count ?? $thread->replies()->count();

        return $repliesCount === 0;
    }
}
