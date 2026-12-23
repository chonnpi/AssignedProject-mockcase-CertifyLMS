<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\QaReply;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Str;

/**
 * 質問スレッドへの新規回答投稿時に、スレッド作成者（受講生）へ送信する通知（アプリ内 + メール）。
 *
 * 作成者以外のユーザーが回答を投稿したタイミングで発火し、クリック時は対象スレッド詳細（qa-board.show）へ遷移する。
 */
final class QaReplyReceivedNotification extends AbstractUserNotification
{
    public function __construct(
        private readonly QaReply $reply,
    ) {}

    public function toMail(object $notifiable): MailMessage
    {
        $responderName = $this->reply->user->name ?? 'メンバー';
        $threadTitle = $this->reply->thread->title ?? '質問スレッド';
        $url = route('qa-board.show', $this->reply->qa_thread_id);

        return (new MailMessage)
            ->subject('【Certify LMS】質問スレッドに新しい回答が投稿されました')
            ->greeting(($notifiable->name ?? 'ご利用者').' 様')
            ->line("質問「{$threadTitle}」に{$responderName}さんから回答が投稿されました。")
            ->line(Str::limit($this->reply->body, 120))
            ->action('質問スレッドを確認する', $url)
            ->salutation('Certify LMS 運営チーム');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $responderName = $this->reply->user->name ?? 'メンバー';
        $threadTitle = $this->reply->thread->title ?? '質問スレッド';

        return [
            'notification_type' => 'qa_reply_received',
            'title' => "質問「{$threadTitle}」に{$responderName}さんから回答がありました",
            'message' => Str::limit($this->reply->body, 100),
            'body' => $this->reply->body,
            'action_url' => route('qa-board.show', $this->reply->qa_thread_id),
        ];
    }
}
