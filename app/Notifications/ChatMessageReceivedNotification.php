<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\ChatMessage;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Str;

/**
 * チャットルームへの新規メッセージ投稿時に、送信者以外の参加者へ送信する通知（アプリ内 + メール）。
 *
 * 受講生または担当コーチのメッセージ送信後に発火し、クリック時は対象チャットルーム（chat.show）へ遷移する。
 */
final class ChatMessageReceivedNotification extends AbstractUserNotification
{
    public function __construct(
        private readonly ChatMessage $message,
    ) {}

    public function toMail(object $notifiable): MailMessage
    {
        $senderName = $this->message->sender->name ?? 'メンバー';
        $url = route('chat.show', $this->message->chat_room_id);

        return (new MailMessage)
            ->subject("【Certify LMS】{$senderName}さんから新しいチャットメッセージが届きました")
            ->greeting(($notifiable->name ?? 'ご利用者').' 様')
            ->line("{$senderName}さんからチャットメッセージが届きました。")
            ->line(Str::limit($this->message->body, 120))
            ->action('チャットを確認する', $url)
            ->salutation('Certify LMS 運営チーム');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $senderName = $this->message->sender->name ?? 'メンバー';

        return [
            'notification_type' => 'chat_message_received',
            'title' => "{$senderName}さんから新しいチャットメッセージが届きました",
            'message' => Str::limit($this->message->body, 100),
            'body' => $this->message->body,
            'action_url' => route('chat.show', $this->message->chat_room_id),
        ];
    }
}
