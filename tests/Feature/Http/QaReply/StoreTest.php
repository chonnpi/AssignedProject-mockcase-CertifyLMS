<?php

declare(strict_types=1);

namespace Tests\Feature\Http\QaReply;

use App\Models\Certification;
use App\Models\CertificationCoachAssignment;
use App\Models\QaThread;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class StoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_post_reply_to_published_thread(): void
    {
        $student = User::factory()->student()->inProgress()->create();
        $thread = QaThread::factory()->create();

        $payload = [
            'body' => '受講生からの回答本文です。',
        ];

        $response = $this->actingAs($student)->post(route('qa-board.replies.store', $thread), $payload);

        $response->assertRedirect(route('qa-board.show', $thread));
        $response->assertSessionHas('success', '回答を投稿しました。');
        $this->assertDatabaseHas('qa_replies', [
            'qa_thread_id' => $thread->id,
            'user_id' => $student->id,
            'body' => '受講生からの回答本文です。',
        ]);
    }

    public function test_assigned_coach_can_post_reply_but_unassigned_coach_and_admin_cannot(): void
    {
        $admin = User::factory()->admin()->create();
        $assignedCoach = User::factory()->coach()->inProgress()->create();
        $unassignedCoach = User::factory()->coach()->inProgress()->create();

        $cert = Certification::factory()->published()->create();
        CertificationCoachAssignment::create([
            'id' => (string) Str::ulid(),
            'certification_id' => $cert->id,
            'user_id' => $assignedCoach->id,
            'assigned_by_user_id' => $admin->id,
            'assigned_at' => now(),
        ]);

        $thread = QaThread::factory()->forCertification($cert)->create();

        $this->actingAs($assignedCoach)
            ->post(route('qa-board.replies.store', $thread), ['body' => '担当コーチからの回答'])
            ->assertRedirect(route('qa-board.show', $thread));

        $this->actingAs($unassignedCoach)
            ->post(route('qa-board.replies.store', $thread), ['body' => '担当外コーチからの回答'])
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('qa-board.replies.store', $thread), ['body' => '管理者からの回答'])
            ->assertForbidden();

        $this->assertDatabaseCount('qa_replies', 1);
    }

    public function test_cannot_post_reply_to_unpublished_certification_thread_or_when_graduated(): void
    {
        $student = User::factory()->student()->inProgress()->create();
        $graduated = User::factory()->student()->graduated()->create();

        $draftCert = Certification::factory()->draft()->create();
        $draftThread = QaThread::factory()->forCertification($draftCert)->create();
        $publishedThread = QaThread::factory()->create();

        $this->actingAs($student)
            ->post(route('qa-board.replies.store', $draftThread), ['body' => '非公開資格への回答'])
            ->assertForbidden();

        $this->actingAs($graduated)
            ->post(route('qa-board.replies.store', $publishedThread), ['body' => '卒業生の回答'])
            ->assertForbidden();
    }
}
