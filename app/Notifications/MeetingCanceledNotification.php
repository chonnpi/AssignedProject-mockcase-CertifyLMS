<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Meeting;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * 1on1 面談キャンセル時に、キャンセル操作者ではないもう一方の当事者へ送信する通知（アプリ内 + メール）。
 *
 * 受講生キャンセル時は担当コーチへ、コーチキャンセル時は受講生へ発火し、クリック時は対象面談詳細（meetings.show）へ遷移する。
 */
final class MeetingCanceledNotification extends AbstractUserNotification
{
    public function __construct(
        private readonly Meeting $meeting,
        private readonly User $canceledBy,
    ) {}

    public function toMail(object $notifiable): MailMessage
    {
        $actorName = $this->canceledBy->name ?? '相手方';
        $scheduled = $this->meeting->scheduled_at->format('Y/m/d H:i');
        $url = route('meetings.show', $this->meeting);

        return (new MailMessage)
            ->subject('【Certify LMS】1on1 面談がキャンセルされました')
            ->greeting(($notifiable->name ?? 'ご利用者').' 様')
            ->line("{$scheduled} 予定の 1on1 面談が{$actorName}さんによりキャンセルされました。")
            ->action('面談詳細を確認する', $url)
            ->salutation('Certify LMS 運営チーム');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $actorName = $this->canceledBy->name ?? '相手方';
        $scheduled = $this->meeting->scheduled_at->format('Y/m/d H:i');

        return [
            'notification_type' => 'meeting_canceled',
            'title' => "{$scheduled} の面談が{$actorName}さんによりキャンセルされました",
            'message' => "キャンセル日時: {$scheduled}",
            'body' => "{$scheduled} に予定されていた 1on1 面談が{$actorName}さんによりキャンセルされました。",
            'action_url' => route('meetings.show', $this->meeting),
        ];
    }
}
