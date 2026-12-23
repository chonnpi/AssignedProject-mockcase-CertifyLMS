<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ChatRoom;
use App\Models\Meeting;
use App\Models\QaThread;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;

/**
 * 開発用 アプリ内通知シーダー。
 *
 * **設計思想(Seeder 業界標準: 既読・未読網羅 + 種別バリエーション + ページネーション確認)**:
 *
 * 1. 固定ユーザー（受講生・コーチ）に **既読・未読を混在** させて投入（未読 6 件 + 既読 16 件 = 計 22 件）。
 *    一覧画面の未読件数表示・タブ切替（全件 / 未読のみ）・ページネーション（20 件超）の動作を実機確認するため。
 *
 * 2. 通知種別は **業務イベント 4 種**（チャット新着 / Q&A 回答 / 面談予約確定 / 面談キャンセル）を網羅し、
 *    種別ごとのアイコン表示と、行クリック時の既読化＋該当画面へのリダイレクト遷移を確認できる状態を作る。
 */
final class NotificationSeeder extends Seeder
{
    public function run(): void
    {
        $student = User::query()->where('email', 'student@certify-lms.test')->first();
        $coach = User::query()->where('email', 'coach@certify-lms.test')->first();

        if ($student === null || $coach === null) {
            return;
        }

        $chatRoom = ChatRoom::query()->first();
        $qaThread = QaThread::query()->first();
        $meeting = Meeting::query()->first();

        $templates = [
            [
                'notification_type' => 'chat_message_received',
                'title' => 'コーチから新しいチャットメッセージが届きました',
                'message' => '学習の進め方について返信しました。ご確認ください。',
                'body' => "お疲れさまです！学習の進め方について返信しました。\n次の模試までに第3章まで進めてみましょう。",
                'action_url' => $chatRoom !== null ? route('chat.show', $chatRoom) : null,
            ],
            [
                'notification_type' => 'qa_reply_received',
                'title' => '質問スレッドに新しい回答が投稿されました',
                'message' => 'アルゴリズムの計算量の求め方について解説を記載しました。',
                'body' => 'アルゴリズムの計算量の求め方について解説を記載しました。詳細はスレッドをご確認ください。',
                'action_url' => $qaThread !== null ? route('qa-board.show', $qaThread) : null,
            ],
            [
                'notification_type' => 'meeting_reserved',
                'title' => '新しい 1on1 面談が予約されました',
                'message' => '次回の面談予約が確定しました。',
                'body' => '次回の 1on1 面談予約が確定しました。予約時間になりましたら面談URLよりご参加ください。',
                'action_url' => $meeting !== null ? route('meetings.show', $meeting) : null,
            ],
            [
                'notification_type' => 'meeting_canceled',
                'title' => '1on1 面談がキャンセルされました',
                'message' => '予定されていた面談がキャンセルされました。',
                'body' => '予定されていた 1on1 面談がキャンセルされました。別日程での再予約をご検討ください。',
                'action_url' => $meeting !== null ? route('meetings.show', $meeting) : null,
            ],
        ];

        foreach ([$student, $coach] as $recipient) {
            for ($i = 0; $i < 22; $i++) {
                $tpl = $templates[$i % count($templates)];
                $createdAt = now()->subHours($i * 2);

                DatabaseNotification::query()->create([
                    'id' => (string) Str::uuid(),
                    'type' => 'App\\Notifications\\SeededNotification',
                    'notifiable_type' => $recipient->getMorphClass(),
                    'notifiable_id' => $recipient->id,
                    'data' => $tpl,
                    'read_at' => $i < 6 ? null : $createdAt->copy()->addMinutes(30),
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);
            }
        }
    }
}
