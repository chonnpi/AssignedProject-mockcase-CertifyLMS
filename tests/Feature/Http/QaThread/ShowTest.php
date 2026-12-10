<?php

declare(strict_types=1);

namespace Tests\Feature\Http\QaThread;

use App\Models\Certification;
use App\Models\CertificationCoachAssignment;
use App\Models\QaReply;
use App\Models\QaThread;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_view_published_thread_and_replies(): void
    {
        $student = User::factory()->student()->inProgress()->create();
        $thread = QaThread::factory()->create(['title' => '質問タイトル詳細', 'body' => '質問の詳しい本文']);
        QaReply::factory()->forThread($thread)->create(['body' => '1件目の回答内容']);

        $response = $this->actingAs($student)->get(route('qa-board.show', $thread));

        $response->assertOk();
        $response->assertViewIs('qa-thread.show');
        $response->assertViewHas('thread');
        $response->assertSee('質問タイトル詳細');
        $response->assertSee('質問の詳しい本文');
        $response->assertSee('1件目の回答内容');
    }

    public function test_coach_can_view_only_assigned_published_thread(): void
    {
        $admin = User::factory()->admin()->create();
        $coach = User::factory()->coach()->inProgress()->create();
        $assignedCert = Certification::factory()->published()->create();
        $unassignedCert = Certification::factory()->published()->create();

        CertificationCoachAssignment::create([
            'id' => (string) Str::ulid(),
            'certification_id' => $assignedCert->id,
            'user_id' => $coach->id,
            'assigned_by_user_id' => $admin->id,
            'assigned_at' => now(),
        ]);

        $assignedThread = QaThread::factory()->forCertification($assignedCert)->create();
        $unassignedThread = QaThread::factory()->forCertification($unassignedCert)->create();

        $this->actingAs($coach)->get(route('qa-board.show', $assignedThread))->assertOk();
        $this->actingAs($coach)->get(route('qa-board.show', $unassignedThread))->assertForbidden();
    }

    public function test_admin_can_view_unpublished_thread_in_admin_route_but_student_cannot(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->inProgress()->create();
        $draftCert = Certification::factory()->draft()->create();
        $draftThread = QaThread::factory()->forCertification($draftCert)->create(['title' => '非公開資格のスレッド']);

        $this->actingAs($student)->get(route('qa-board.show', $draftThread))->assertForbidden();

        $response = $this->actingAs($admin)->get(route('admin.qa-board.show', $draftThread));
        $response->assertOk();
        $response->assertViewIs('qa-thread.show');
        $response->assertSee('非公開資格のスレッド');
    }
}
