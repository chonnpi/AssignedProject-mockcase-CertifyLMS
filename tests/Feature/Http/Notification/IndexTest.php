<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Notification;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * 通知一覧 Index の HTTP 挙動を検証する Feature テスト。
 * 自分宛通知の一覧表示・未読タブ絞り込み・未読件数表示・20件ページネーション・他人の通知非表示・未ログイン拒否を網羅する。
 */
class IndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_own_notifications_with_unread_count(): void
    {
        $student = User::factory()->student()->create();
        $other = User::factory()->student()->create();

        $this->createNotification($student, ['title' => '自分宛の未読通知'], null);
        $this->createNotification($student, ['title' => '自分宛の既読通知'], now());
        $this->createNotification($other, ['title' => '他人宛の通知'], null);

        $response = $this->actingAs($student)->get(route('notifications.index'));

        $response->assertOk();
        $response->assertViewIs('notifications.index');
        $response->assertViewHas(['notifications', 'unreadCount', 'tab']);
        $this->assertSame(1, $response->viewData('unreadCount'));
        $response->assertSee('自分宛の未読通知');
        $response->assertSee('自分宛の既読通知');
        $response->assertDontSee('他人宛の通知');
    }

    public function test_unread_tab_shows_only_unread_notifications(): void
    {
        $coach = User::factory()->coach()->create();

        $this->createNotification($coach, ['title' => '未読メッセージ'], null);
        $this->createNotification($coach, ['title' => '既読メッセージ'], now());

        $response = $this->actingAs($coach)->get(route('notifications.index', ['tab' => 'unread']));

        $response->assertOk();
        $response->assertSee('未読メッセージ');
        $response->assertDontSee('既読メッセージ');
    }

    public function test_paginates_20_per_page(): void
    {
        $student = User::factory()->student()->create();

        for ($i = 0; $i < 22; $i++) {
            $this->createNotification($student, ['title' => "通知 {$i}"], null);
        }

        $response = $this->actingAs($student)->get(route('notifications.index'));

        $response->assertOk();
        $notifications = $response->viewData('notifications');
        $this->assertSame(20, $notifications->perPage());
        $this->assertSame(22, $notifications->total());
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('notifications.index'))->assertRedirect(route('login'));
    }

    /**
     * @param array<string, mixed> $data
     */
    private function createNotification(User $recipient, array $data, mixed $readAt): DatabaseNotification
    {
        return DatabaseNotification::query()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\TestNotification',
            'notifiable_type' => $recipient->getMorphClass(),
            'notifiable_id' => $recipient->id,
            'data' => array_merge([
                'notification_type' => 'chat_message_received',
                'title' => 'テスト通知',
                'message' => 'プレビュー本文',
                'body' => '詳細本文',
                'action_url' => null,
            ], $data),
            'read_at' => $readAt,
        ]);
    }
}
