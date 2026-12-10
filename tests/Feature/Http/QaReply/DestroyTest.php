<?php

declare(strict_types=1);

namespace Tests\Feature\Http\QaReply;

use App\Models\QaReply;
use App\Models\QaThread;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DestroyTest extends TestCase
{
    use RefreshDatabase;

    public function test_author_can_delete_own_reply(): void
    {
        $author = User::factory()->student()->inProgress()->create();
        $thread = QaThread::factory()->create();
        $reply = QaReply::factory()->forThread($thread)->byUser($author)->create();

        $response = $this->actingAs($author)->delete(route('qa-board.replies.destroy', [$thread, $reply]));

        $response->assertRedirect(route('qa-board.show', $thread));
        $response->assertSessionHas('success', '回答を削除しました。');
        $this->assertDatabaseMissing('qa_replies', ['id' => $reply->id]);
    }

    public function test_other_user_cannot_delete_reply(): void
    {
        $author = User::factory()->student()->inProgress()->create();
        $other = User::factory()->student()->inProgress()->create();
        $thread = QaThread::factory()->create();
        $reply = QaReply::factory()->forThread($thread)->byUser($author)->create();

        $this->actingAs($other)
            ->delete(route('qa-board.replies.destroy', [$thread, $reply]))
            ->assertForbidden();

        $this->assertDatabaseHas('qa_replies', ['id' => $reply->id]);
    }

    public function test_admin_can_delete_any_reply_via_moderation_endpoint(): void
    {
        $admin = User::factory()->admin()->create();
        $thread = QaThread::factory()->create();
        $reply = QaReply::factory()->forThread($thread)->create();

        $response = $this->actingAs($admin)->delete(route('admin.qa-board.replies.destroy', [$thread, $reply]));

        $response->assertRedirect(route('admin.qa-board.show', $thread));
        $response->assertSessionHas('success', '回答を削除しました。');
        $this->assertDatabaseMissing('qa_replies', ['id' => $reply->id]);
    }
}
