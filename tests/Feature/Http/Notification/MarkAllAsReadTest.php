<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Notification;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * 通知一括既読化 MarkAllAsRead（POST /notifications/read-all）の HTTP 挙動を検証する Feature テスト。
 * 自分の未読通知すべてが既読になり、他人の未読通知は影響を受けないことを検証する。
 */
class MarkAllAsReadTest extends TestCase
{
    use RefreshDatabase;

    public function test_marks_all_own_unread_notifications_as_read_without_affecting_others(): void
    {
        $student = User::factory()->student()->create();
        $other = User::factory()->student()->create();

        $own1 = $this->createUnreadNotification($student);
        $own2 = $this->createUnreadNotification($student);
        $othersNotification = $this->createUnreadNotification($other);

        $response = $this->actingAs($student)->post(route('notifications.markAllAsRead'));

        $response->assertRedirect(route('notifications.index'));
        $response->assertSessionHas('success', 'すべての通知を既読にしました。');

        $this->assertNotNull($own1->fresh()->read_at);
        $this->assertNotNull($own2->fresh()->read_at);
        $this->assertNull($othersNotification->fresh()->read_at);
    }

    private function createUnreadNotification(User $recipient): DatabaseNotification
    {
        return DatabaseNotification::query()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\TestNotification',
            'notifiable_type' => $recipient->getMorphClass(),
            'notifiable_id' => $recipient->id,
            'data' => [
                'notification_type' => 'chat_message_received',
                'title' => '未読通知',
                'message' => '本文',
                'body' => '本文',
                'action_url' => null,
            ],
            'read_at' => null,
        ]);
    }
}
