<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Notification;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * 通知詳細 Show（GET /notifications/{notification}）の HTTP 挙動を検証する Feature テスト。
 * 本人宛通知の詳細表示と既読化、他人宛通知へのアクセス 403 拒否を検証する。
 */
class ShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_view_own_notification_detail_and_marks_as_read(): void
    {
        $student = User::factory()->student()->create();
        $notification = $this->createNotification($student, [
            'title' => '重要なお知らせタイトル',
            'body' => '詳細な通知本文です。',
        ]);

        $response = $this->actingAs($student)->get(route('notifications.show', $notification));

        $response->assertOk();
        $response->assertViewIs('notifications.show');
        $response->assertSee('重要なお知らせタイトル');
        $response->assertSee('詳細な通知本文です。');
        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_user_cannot_view_other_users_notification_detail(): void
    {
        $owner = User::factory()->student()->create();
        $other = User::factory()->student()->create();
        $notification = $this->createNotification($owner, []);

        $this->actingAs($other)->get(route('notifications.show', $notification))->assertForbidden();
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
                'title' => '通知',
                'message' => 'プレビュー',
                'body' => '本文',
                'action_url' => null,
            ], $data),
            'read_at' => null,
        ]);
    }
}
