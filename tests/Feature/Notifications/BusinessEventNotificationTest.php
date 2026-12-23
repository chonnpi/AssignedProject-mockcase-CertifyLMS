<?php

declare(strict_types=1);

namespace Tests\Feature\Notifications;

use App\Enums\UserStatus;
use App\Models\Certification;
use App\Models\ChatMember;
use App\Models\ChatRoom;
use App\Models\CoachAvailability;
use App\Models\Enrollment;
use App\Models\Meeting;
use App\Models\QaThread;
use App\Models\User;
use App\Notifications\ChatMessageReceivedNotification;
use App\Notifications\MeetingCanceledNotification;
use App\Notifications\MeetingReservedNotification;
use App\Notifications\QaReplyReceivedNotification;
use App\UseCases\Chat\StoreMessageAction;
use App\UseCases\QaReply\StoreAction as StoreQaReplyAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * 業務イベント（チャット送信・Q&A回答投稿・面談予約・面談キャンセル）による
 * アプリ内 + メール通知の発火と、利用状態・ロールに基づく配信対象制御を検証する Feature テスト。
 */
class BusinessEventNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_chat_message_sends_notification_to_other_room_members_only(): void
    {
        Event::fake();
        Notification::fake();

        $student = User::factory()->student()->create(['status' => UserStatus::InProgress]);
        $coach = User::factory()->coach()->create(['status' => UserStatus::InProgress]);
        $certification = Certification::factory()->published()->create();
        $enrollment = Enrollment::factory()->create([
            'user_id' => $student->id,
            'certification_id' => $certification->id,
        ]);
        $room = ChatRoom::factory()->create(['enrollment_id' => $enrollment->id]);
        ChatMember::factory()->create(['chat_room_id' => $room->id, 'user_id' => $student->id]);
        ChatMember::factory()->create(['chat_room_id' => $room->id, 'user_id' => $coach->id]);

        app(StoreMessageAction::class)($student, $room, ['body' => '質問があります']);

        Notification::assertSentTo($coach, ChatMessageReceivedNotification::class);
        Notification::assertNotSentTo($student, ChatMessageReceivedNotification::class);
    }

    public function test_qa_reply_sends_notification_to_thread_owner_except_self_reply(): void
    {
        Notification::fake();

        $student = User::factory()->student()->create(['status' => UserStatus::InProgress]);
        $coach = User::factory()->coach()->create(['status' => UserStatus::InProgress]);
        $thread = QaThread::factory()->create(['user_id' => $student->id]);

        // コーチからの回答はスレッド作成者へ通知
        app(StoreQaReplyAction::class)($thread, $coach, ['body' => 'こちらの方法で解決できます']);
        Notification::assertSentTo($student, QaReplyReceivedNotification::class);

        // スレッド作成者自身の追記は通知しない
        Notification::fake();
        app(StoreQaReplyAction::class)($thread, $student, ['body' => '自己解決しました']);
        Notification::assertNotSentTo($student, QaReplyReceivedNotification::class);
    }

    public function test_meeting_reservation_and_cancel_send_notifications_to_counterparty(): void
    {
        Notification::fake();

        $student = User::factory()->student()->create([
            'status' => UserStatus::InProgress,
            'max_meetings' => 5,
        ]);
        $coach = User::factory()->coach()->create(['status' => UserStatus::InProgress]);
        $certification = Certification::factory()->published()->create();
        $admin = User::factory()->admin()->create();
        $certification->coaches()->attach($coach->id, [
            'assigned_by_user_id' => $admin->id,
            'assigned_at' => now(),
        ]);
        $enrollment = Enrollment::factory()->create([
            'user_id' => $student->id,
            'certification_id' => $certification->id,
        ]);

        $scheduledAt = now()->addDays(2)->setTime(10, 0, 0);
        CoachAvailability::factory()->create([
            'coach_id' => $coach->id,
            'day_of_week' => $scheduledAt->dayOfWeek,
            'start_time' => '09:00:00',
            'end_time' => '18:00:00',
            'is_active' => true,
        ]);

        // 予約確定 → 担当コーチへ通知
        $this->actingAs($student)->post(route('meetings.store', $enrollment), [
            'scheduled_at' => $scheduledAt->toDateTimeString(),
            'topic' => '学習計画の相談',
        ])->assertRedirect();

        $meeting = Meeting::query()->firstOrFail();
        Notification::assertSentTo($coach, MeetingReservedNotification::class);

        // 受講生によるキャンセル → 担当コーチへ通知
        Notification::fake();
        $this->actingAs($student)->post(route('meetings.cancel', $meeting))->assertRedirect();
        Notification::assertSentTo($coach, MeetingCanceledNotification::class);
        Notification::assertNotSentTo($student, MeetingCanceledNotification::class);
    }

    public function test_ineligible_recipients_do_not_receive_channels(): void
    {
        $admin = User::factory()->admin()->create(['status' => UserStatus::InProgress]);
        $withdrawn = User::factory()->student()->create(['status' => UserStatus::Withdrawn]);
        $invited = User::factory()->student()->create(['status' => UserStatus::Invited]);
        $activeStudent = User::factory()->student()->create(['status' => UserStatus::InProgress]);

        $thread = QaThread::factory()->create(['user_id' => $activeStudent->id]);
        $reply = $thread->replies()->create(['user_id' => $activeStudent->id, 'body' => 'テスト']);
        $notification = new QaReplyReceivedNotification($reply);

        $this->assertSame([], $notification->via($admin));
        $this->assertSame([], $notification->via($withdrawn));
        $this->assertSame([], $notification->via($invited));
        $this->assertSame(['database', 'mail'], $notification->via($activeStudent));
    }
}
