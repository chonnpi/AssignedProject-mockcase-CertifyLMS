<?php

declare(strict_types=1);

namespace App\UseCases\QaReply;

use App\Models\QaReply;
use App\Models\QaThread;
use App\Models\User;
use App\Notifications\QaReplyReceivedNotification;

/**
 * 質問スレッドへの回答を新規作成するユースケース。
 *
 * 対象スレッドを閲覧可能な受講生・担当コーチが回答を投稿できる。
 * 質問投稿者自身の返信時は通知を送らない。
 */
final class StoreAction
{
    /**
     * @param array{body: string} $validated
     */
    public function __invoke(QaThread $thread, User $auth, array $validated): QaReply
    {
        $reply = $thread->replies()->create([
            'user_id' => $auth->id,
            'body' => $validated['body'],
        ]);

        if ($thread->user_id !== $auth->id) {
            $reply->load(['user', 'thread']);
            $thread->user?->notify(new QaReplyReceivedNotification($reply));
        }

        return $reply;
    }
}
