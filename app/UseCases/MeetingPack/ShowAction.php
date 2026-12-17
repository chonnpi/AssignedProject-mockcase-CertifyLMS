<?php

declare(strict_types=1);

namespace App\UseCases\MeetingPack;

use App\Models\MeetingPack;

/**
 * 面談パック詳細表示用に関連リレーション（作成者・更新者）を読み込むユースケース。
 */
final class ShowAction
{
    public function __invoke(MeetingPack $plan): MeetingPack
    {
        return $plan->load(['createdBy', 'updatedBy']);
    }
}
