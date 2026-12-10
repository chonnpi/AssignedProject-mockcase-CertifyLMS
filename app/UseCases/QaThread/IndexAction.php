<?php

declare(strict_types=1);

namespace App\UseCases\QaThread;

use App\Models\QaThread;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * 質問掲示板のスレッド一覧をフィルタ付きで返すユースケース。
 *
 * - admin: 全資格配下の QaThread
 * - coach: 公開中かつ担当資格配下の QaThread のみ
 * - student: 公開中資格配下の QaThread のみ
 * フィルタ: status / certification_id / keyword(タイトル・本文の部分一致)
 */
final class IndexAction
{
    /**
     * @return LengthAwarePaginator<QaThread>
     */
    public function __invoke(
        User $viewer,
        ?string $status = null,
        ?string $certificationId = null,
        ?string $keyword = null,
        bool $isAdminContext = false,
        int $perPage = 20,
    ): LengthAwarePaginator {
        return QaThread::query()
            ->visibleTo($viewer, $isAdminContext)
            ->filter([
                'status' => $status,
                'certification_id' => $certificationId,
                'keyword' => $keyword,
            ])
            ->with(['user', 'certification'])
            ->withCount('replies')
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->withQueryString();
    }
}
