<?php

declare(strict_types=1);

namespace Tests\Feature\Http\QaThread;

use App\Models\Certification;
use App\Models\QaThread;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnresolveTest extends TestCase
{
    use RefreshDatabase;

    public function test_author_unresolves_resolved_thread(): void
    {
        $author = User::factory()->student()->inProgress()->create();
        $thread = QaThread::factory()->byUser($author)->resolved()->create();

        $response = $this->actingAs($author)->post(route('qa-board.unresolve', $thread));

        $response->assertRedirect(route('qa-board.show', $thread));
        $response->assertSessionHas('success', '質問を未解決に戻しました。');
        $this->assertSame('unresolved', $thread->fresh()->status->value);
        $this->assertNull($thread->fresh()->resolved_at);
    }

    public function test_cannot_unresolve_when_certification_is_unpublished(): void
    {
        $author = User::factory()->student()->inProgress()->create();
        $draftCert = Certification::factory()->draft()->create();
        $thread = QaThread::factory()->byUser($author)->forCertification($draftCert)->resolved()->create();

        $this->actingAs($author)
            ->post(route('qa-board.unresolve', $thread))
            ->assertForbidden();
    }

    public function test_other_student_coach_and_admin_cannot_unresolve(): void
    {
        $author = User::factory()->student()->inProgress()->create();
        $otherStudent = User::factory()->student()->inProgress()->create();
        $coach = User::factory()->coach()->inProgress()->create();
        $admin = User::factory()->admin()->create();
        $thread = QaThread::factory()->byUser($author)->resolved()->create();

        $this->actingAs($otherStudent)->post(route('qa-board.unresolve', $thread))->assertForbidden();
        $this->actingAs($coach)->post(route('qa-board.unresolve', $thread))->assertForbidden();
        $this->actingAs($admin)->post(route('qa-board.unresolve', $thread))->assertForbidden();
    }
}
