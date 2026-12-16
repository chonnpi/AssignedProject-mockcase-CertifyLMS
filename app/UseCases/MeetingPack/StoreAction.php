<?php

declare(strict_types=1);

namespace App\UseCases\MeetingPack;

use App\Enums\MeetingPackStatus;
use App\Models\MeetingPack;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * 面談パックマスタを新規作成（初期状態: 下書き）するユースケース。
 */
final class StoreAction
{
    /**
     * @param array<string, mixed> $validated
     */
    public function __invoke(User $admin, array $validated): MeetingPack
    {
        return DB::transaction(function () use ($admin, $validated) {
            return MeetingPack::create([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'meeting_count' => $validated['meeting_count'],
                'price' => $validated['price'],
                'stripe_price_id' => $validated['stripe_price_id'] ?? null,
                'status' => MeetingPackStatus::Draft->value,
                'sort_order' => $validated['sort_order'] ?? 0,
                'created_by_user_id' => $admin->id,
                'updated_by_user_id' => $admin->id,
            ]);
        });
    }
}
