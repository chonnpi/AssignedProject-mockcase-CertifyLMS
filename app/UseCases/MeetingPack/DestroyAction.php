<?php

declare(strict_types=1);

namespace App\UseCases\MeetingPack;

use App\Enums\MeetingPackStatus;
use App\Exceptions\MeetingPack\MeetingPackInvalidTransitionException;
use App\Models\MeetingPack;
use Illuminate\Support\Facades\DB;

/**
 * 面談パックマスタを物理削除するユースケース（公開中のパックは削除不可で 409）。
 */
final class DestroyAction
{
    /**
     * @throws MeetingPackInvalidTransitionException 公開中のパックに対する呼出
     */
    public function __invoke(MeetingPack $plan): void
    {
        if ($plan->status === MeetingPackStatus::Published) {
            throw MeetingPackInvalidTransitionException::forDeletePublished();
        }

        DB::transaction(function () use ($plan): void {
            $plan->delete();
        });
    }
}
