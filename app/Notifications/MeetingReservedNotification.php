<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Meeting;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * 1on1 面談予約確定時に担当コーチへ送信する通知（アプリ内 + メール）。
 *
 * 受講生が面談を予約したタイミングで発火し、クリック時は対象面談の詳細画面（meetings.show）へ遷移する。
 */
final class MeetingReservedNotification extends AbstractUserNotification
{
    public function __construct(
        private readonly Meeting $meeting,
    ) {}

    public function toMail(object $notifiable): MailMessage
    {
        $studentName = $this->meeting->student->name ?? '受講生';
        $scheduled = $this->meeting->scheduled_at->format('Y/m/d H:i');
        $url = route('meetings.show', $this->meeting);

        return (new MailMessage)
            ->subject('【Certify LMS】新しい 1on1 面談が予約されました')
            ->greeting(($notifiable->name ?? 'ご利用者').' 様')
            ->line("{$studentName}さんから新しい 1on1 面談の予約が入りました。")
            ->line("予約日時: {$scheduled}")
            ->action('面談詳細を確認する', $url)
            ->salutation('Certify LMS 運営チーム');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $studentName = $this->meeting->student->name ?? '受講生';
        $scheduled = $this->meeting->scheduled_at->format('Y/m/d H:i');

        return [
            'notification_type' => 'meeting_reserved',
            'title' => "{$studentName}さんから面談が予約されました（{$scheduled}）",
            'message' => $this->meeting->topic ?: "予約日時: {$scheduled}",
            'body' => "受講生: {$studentName}\n予約日時: {$scheduled}".($this->meeting->topic ? "\n相談内容: {$this->meeting->topic}" : ''),
            'action_url' => route('meetings.show', $this->meeting),
        ];
    }
}
