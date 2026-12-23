<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Notification;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * 通知個別既読化 MarkAsRead（POST /notifications/{notification}/read）の HTTP 挙動を検証する Feature テスト。
 * 既読化と同時に action_url へリダイレクトすること、action_url なし時は通知詳細画面へ遷移すること、
 * 他人宛通知の既読化を 403 で拒否することを検証する。
 */
class MarkAsReadTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_marks_own_notification_as_read_and_redirects_to_action_url(): void
    {
        $student = User::factory()->student()->create();
        $targetUrl = route('dashboard.index');
        $notification = $this->createNotification($student, ['action_url' => $targetUrl]);

        $response = $this->actingAs($student)->post(route('notifications.markAsRead', $notification));

        $response->assertRedirect($targetUrl);
        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_redirects_to_notification_show_when_action_url_is_null(): void
    {
        $student = User::factory()->student()->create();
        $notification = $this->createNotification($student, ['action_url' => null]);

        $response = $this->actingAs($student)->post(route('notifications.markAsRead', $notification));

        $response->assertRedirect(route('notifications.show', $notification));
        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_user_cannot_mark_other_users_notification_as_read(): void
    {
        $owner = User::factory()->student()->create();
        $other = User::factory()->student()->create();
        $notification = $this->createNotification($owner, ['action_url' => route('dashboard.index')]);

        $response = $this->actingAs($other)->post(route('notifications.markAsRead', $notification));

        $response->assertForbidden();
        $this->assertNull($notification->fresh()->read_at);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function createNotification(User $recipient, array $data): DatabaseNotification
    {
        return DatabaseNotification::query()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\TestNotification',
            'notifiable_type' => $recipient->getMorphClass(),
            'notifiable_id' => $recipient->id,
            'data' => array_merge([
                'notification_type' => 'chat_message_received',
                'title' => 'テスト通知',
                'message' => 'プレビュー',
                'body' => '本文',
                'action_url' => null,
            ], $data),
            'read_at' => null,
        ]);
    }
}
