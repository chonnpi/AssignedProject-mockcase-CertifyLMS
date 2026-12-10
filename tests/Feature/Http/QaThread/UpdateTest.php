<?php

declare(strict_types=1);

namespace Tests\Feature\Http\QaThread;

use App\Models\Certification;
use App\Models\QaThread;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_author_can_view_edit_form_and_update_thread(): void
    {
        $author = User::factory()->student()->inProgress()->create();
        $thread = QaThread::factory()->byUser($author)->create([
            'title' => 'Old Title',
            'body' => 'Old Body',
        ]);

        $this->actingAs($author)
            ->get(route('qa-board.edit', $thread))
            ->assertOk()
            ->assertViewIs('qa-thread.edit')
            ->assertViewHas('thread');

        $payload = [
            'title' => 'New Title',
            'body' => '更新後の本文',
        ];

        $response = $this->actingAs($author)->patch(route('qa-board.update', $thread), $payload);

        $response->assertRedirect(route('qa-board.show', $thread));
        $response->assertSessionHas('success', '質問を更新しました。');
        $this->assertDatabaseHas('qa_threads', [
            'id' => $thread->id,
            'title' => 'New Title',
            'body' => '更新後の本文',
        ]);
    }

    public function test_certification_id_is_unchanged_even_if_payload_includes_certification_id(): void
    {
        $author = User::factory()->student()->inProgress()->create();
        $originalCert = Certification::factory()->published()->create();
        $otherCert = Certification::factory()->published()->create();
        $thread = QaThread::factory()
            ->byUser($author)
            ->forCertification($originalCert)
            ->create();

        $payload = [
            'certification_id' => $otherCert->id,
            'title' => $thread->title,
            'body' => $thread->body,
        ];

        $this->actingAs($author)->patch(route('qa-board.update', $thread), $payload);

        $this->assertSame($originalCert->id, $thread->fresh()->certification_id);
    }

    public function test_other_student_coach_and_admin_cannot_update(): void
    {
        $author = User::factory()->student()->inProgress()->create();
        $otherStudent = User::factory()->student()->inProgress()->create();
        $coach = User::factory()->coach()->inProgress()->create();
        $admin = User::factory()->admin()->create();
        $thread = QaThread::factory()->byUser($author)->create();

        $payload = [
            'title' => 'Hack Title',
            'body' => 'Hack Body',
        ];

        $this->actingAs($otherStudent)->get(route('qa-board.edit', $thread))->assertForbidden();
        $this->actingAs($otherStudent)->patch(route('qa-board.update', $thread), $payload)->assertForbidden();
        $this->actingAs($coach)->patch(route('qa-board.update', $thread), $payload)->assertForbidden();
        $this->actingAs($admin)->patch(route('qa-board.update', $thread), $payload)->assertForbidden();
    }
}
