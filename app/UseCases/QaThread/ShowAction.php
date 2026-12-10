<?php

declare(strict_types=1);

namespace App\UseCases\QaThread;

use App\Models\QaThread;

/**
 * 質問掲示板のスレッド詳細表示に必要な関連データを読み込むユースケース。
 *
 * N+1 回避のため `user` / `certification` / `replies.user` を Eager Load する。
 */
final class ShowAction
{
    public function __invoke(QaThread $thread): QaThread
    {
        return $thread
            ->load(['user', 'certification', 'replies.user'])
            ->loadCount('replies');
    }
}
