<?php

declare(strict_types=1);

namespace Tests\Feature\Http\QaThread;

use App\Models\Certification;
use App\Models\QaThread;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResolveTest extends TestCase
{
    use RefreshDatabase;

    public function test_author_resolves_unresolved_thread(): void
    {
        $author = User::factory()->student()->inProgress()->create();
        $thread = QaThread::factory()->byUser($author)->unresolved()->create();

        $response = $this->actingAs($author)->post(route('qa-board.resolve', $thread));

        $response->assertRedirect(route('qa-board.show', $thread));
        $response->assertSessionHas('success', '質問を解決済にしました。');
        $this->assertSame('resolved', $thread->fresh()->status->value);
        $this->assertNotNull($thread->fresh()->resolved_at);
    }

    public function test_cannot_resolve_when_certification_is_unpublished(): void
    {
        $author = User::factory()->student()->inProgress()->create();
        $draftCert = Certification::factory()->draft()->create();
        $thread = QaThread::factory()->byUser($author)->forCertification($draftCert)->unresolved()->create();

        $this->actingAs($author)
            ->post(route('qa-board.resolve', $thread))
            ->assertForbidden();
    }

    public function test_other_student_coach_and_admin_cannot_resolve(): void
    {
        $author = User::factory()->student()->inProgress()->create();
        $otherStudent = User::factory()->student()->inProgress()->create();
        $coach = User::factory()->coach()->inProgress()->create();
        $admin = User::factory()->admin()->create();
        $thread = QaThread::factory()->byUser($author)->unresolved()->create();

        $this->actingAs($otherStudent)->post(route('qa-board.resolve', $thread))->assertForbidden();
        $this->actingAs($coach)->post(route('qa-board.resolve', $thread))->assertForbidden();
        $this->actingAs($admin)->post(route('qa-board.resolve', $thread))->assertForbidden();
    }
}
