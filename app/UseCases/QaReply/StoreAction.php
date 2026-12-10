<?php

declare(strict_types=1);

namespace App\UseCases\QaReply;

use App\Models\QaReply;
use App\Models\QaThread;
use App\Models\User;

/**
 * 質問スレッドへの回答を新規作成するユースケース。
 *
 * 対象スレッドを閲覧可能な受講生・担当コーチが回答を投稿できる。
 */
final class StoreAction
{
    /**
     * @param array{body: string} $validated
     */
    public function __invoke(QaThread $thread, User $auth, array $validated): QaReply
    {
        return $thread->replies()->create([
            'user_id' => $auth->id,
            'body' => $validated['body'],
        ]);
    }
}
