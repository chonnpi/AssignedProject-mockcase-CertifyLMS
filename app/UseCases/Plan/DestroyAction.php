<?php

declare(strict_types=1);

namespace App\UseCases\Plan;

use App\Enums\PlanStatus;
use App\Exceptions\Plan\PlanInvalidTransitionException;
use App\Models\Plan;
use Illuminate\Support\Facades\DB;

/**
 * 受講プランマスタを物理削除するユースケース（下書き以外、または受講者・履歴が紐づく場合は削除不可で 409）。
 */
final class DestroyAction
{
    /**
     * @throws PlanInvalidTransitionException 下書き以外、または受講者・履歴が紐づく場合
     */
    public function __invoke(Plan $plan): void
    {
        if ($plan->status !== PlanStatus::Draft || $plan->users()->exists() || $plan->userPlanLogs()->exists()) {
            throw PlanInvalidTransitionException::forDeleteRestricted();
        }

        DB::transaction(function () use ($plan): void {
            $plan->delete();
        });
    }
}
