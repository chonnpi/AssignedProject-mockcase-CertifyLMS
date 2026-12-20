<?php

declare(strict_types=1);

namespace App\UseCases\Plan;

use App\Models\Plan;

/**
 * 受講プラン詳細表示用に関連リレーション（受講者・作成者・更新者）を読み込むユースケース。
 */
final class ShowAction
{
    public function __invoke(Plan $plan): Plan
    {
        return $plan->load(['createdBy', 'updatedBy', 'users']);
    }
}
