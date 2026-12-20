<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\PlanStatus;
use App\Enums\UserRole;
use App\Models\Plan;
use App\Models\User;

/**
 * 受講プランマスタ（Plan）の認可ルール。
 * 全操作は管理者（admin）のみ許可し、削除は「下書き かつ 受講者・プラン履歴が 0 件」の場合のみ許可する。
 */
class PlanPolicy
{
    public function viewAny(User $auth): bool
    {
        return $auth->role === UserRole::Admin;
    }

    public function view(User $auth, Plan $plan): bool
    {
        return $auth->role === UserRole::Admin;
    }

    public function create(User $auth): bool
    {
        return $auth->role === UserRole::Admin;
    }

    public function update(User $auth, Plan $plan): bool
    {
        return $auth->role === UserRole::Admin;
    }

    public function delete(User $auth, Plan $plan): bool
    {
        if ($auth->role !== UserRole::Admin) {
            return false;
        }

        if ($plan->status !== PlanStatus::Draft) {
            return false;
        }

        $usersCount = $plan->users_count ?? $plan->users()->count();
        $logsCount = $plan->user_plan_logs_count ?? $plan->userPlanLogs()->count();

        return $usersCount === 0 && $logsCount === 0;
    }

    public function publish(User $auth, Plan $plan): bool
    {
        return $auth->role === UserRole::Admin;
    }

    public function archive(User $auth, Plan $plan): bool
    {
        return $auth->role === UserRole::Admin;
    }

    public function unarchive(User $auth, Plan $plan): bool
    {
        return $auth->role === UserRole::Admin;
    }
}
