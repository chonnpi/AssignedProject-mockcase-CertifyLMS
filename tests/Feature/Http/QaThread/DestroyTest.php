<?php

declare(strict_types=1);

namespace Tests\Feature\Http\QaThread;

use App\Models\QaReply;
use App\Models\QaThread;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DestroyTest extends TestCase
{
    use RefreshDatabase;

    public function test_author_can_delete_thread_when_replies_count_is_zero(): void
    {
        $author = User::factory()->student()->inProgress()->create();
        $thread = QaThread::factory()->byUser($author)->create();

        $response = $this->actingAs($author)->delete(route('qa-board.destroy', $thread));

        $response->assertRedirect(route('qa-board.index'));
        $response->assertSessionHas('success', '質問を削除しました。');
        $this->assertDatabaseMissing('qa_threads', ['id' => $thread->id]);
    }

    public function test_author_cannot_delete_thread_when_replies_exist(): void
    {
        $author = User::factory()->student()->inProgress()->create();
        $thread = QaThread::factory()->byUser($author)->create();
        QaReply::factory()->forThread($thread)->create();

        $this->actingAs($author)
            ->delete(route('qa-board.destroy', $thread))
            ->assertForbidden();

        $this->assertDatabaseHas('qa_threads', ['id' => $thread->id]);
    }

    public function test_other_student_and_coach_cannot_delete_thread(): void
    {
        $author = User::factory()->student()->inProgress()->create();
        $otherStudent = User::factory()->student()->inProgress()->create();
        $coach = User::factory()->coach()->inProgress()->create();
        $thread = QaThread::factory()->byUser($author)->create();

        $this->actingAs($otherStudent)->delete(route('qa-board.destroy', $thread))->assertForbidden();
        $this->actingAs($coach)->delete(route('qa-board.destroy', $thread))->assertForbidden();
    }

    public function test_admin_can_delete_thread_even_with_replies(): void
    {
        $admin = User::factory()->admin()->create();
        $thread = QaThread::factory()->create();
        $reply = QaReply::factory()->forThread($thread)->create();

        $response = $this->actingAs($admin)->delete(route('admin.qa-board.destroy', $thread));

        $response->assertRedirect(route('admin.qa-board.index'));
        $response->assertSessionHas('success', '質問を削除しました。');
        $this->assertDatabaseMissing('qa_threads', ['id' => $thread->id]);
        $this->assertDatabaseMissing('qa_replies', ['id' => $reply->id]);
    }
}
