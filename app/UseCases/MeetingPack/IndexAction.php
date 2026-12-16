<?php

declare(strict_types=1);

namespace App\UseCases\MeetingPack;

use App\Enums\MeetingPackStatus;
use App\Models\MeetingPack;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * 面談パックマスタ一覧の検索・絞り込み・ページネーションを取得するユースケース。
 */
final class IndexAction
{
    /**
     * @return LengthAwarePaginator<int, MeetingPack>
     */
    public function __invoke(?string $keyword = null, ?MeetingPackStatus $status = null): LengthAwarePaginator
    {
        $query = MeetingPack::query()->ordered();

        if ($keyword !== null && $keyword !== '') {
            $query->where('name', 'LIKE', '%'.$keyword.'%');
        }

        if ($status !== null) {
            $query->where('status', $status->value);
        }

        return $query->paginate(20)->withQueryString();
    }
}
