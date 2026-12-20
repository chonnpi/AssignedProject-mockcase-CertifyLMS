<?php

declare(strict_types=1);

namespace App\UseCases\Plan;

use App\Enums\PlanStatus;
use App\Models\Plan;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * 受講プランマスタ一覧の検索・絞り込み・ページネーションを取得するユースケース。
 */
final class IndexAction
{
    /**
     * @return LengthAwarePaginator<int, Plan>
     */
    public function __invoke(?string $keyword = null, ?PlanStatus $status = null): LengthAwarePaginator
    {
        $query = Plan::query()->withCount('users')->ordered();

        if ($keyword !== null && $keyword !== '') {
            $query->where('name', 'LIKE', '%'.$keyword.'%');
        }

        if ($status !== null) {
            $query->where('status', $status->value);
        }

        return $query->paginate(20)->withQueryString();
    }
}
