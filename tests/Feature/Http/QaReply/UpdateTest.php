<?php

declare(strict_types=1);

namespace Tests\Feature\Http\QaReply;

use App\Models\Certification;
use App\Models\QaReply;
use App\Models\QaThread;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_author_can_view_edit_form_and_update_reply(): void
    {
        $author = User::factory()->student()->inProgress()->create();
        $thread = QaThread::factory()->create();
        $reply = QaReply::factory()->forThread($thread)->byUser($author)->create([
            'body' => 'Old Reply Body',
        ]);

        $this->actingAs($author)
            ->get(route('qa-board.replies.edit', [$thread, $reply]))
            ->assertOk()
            ->assertViewIs('qa-thread.reply-edit')
            ->assertViewHas(['thread', 'reply']);

        $payload = [
            'body' => '更新後の回答本文',
        ];

        $response = $this->actingAs($author)->patch(route('qa-board.replies.update', [$thread, $reply]), $payload);

        $response->assertRedirect(route('qa-board.show', $thread));
        $response->assertSessionHas('success', '回答を更新しました。');
        $this->assertDatabaseHas('qa_replies', [
            'id' => $reply->id,
            'body' => '更新後の回答本文',
        ]);
    }

    public function test_other_user_admin_and_unpublished_thread_cannot_update(): void
    {
        $author = User::factory()->student()->inProgress()->create();
        $other = User::factory()->student()->inProgress()->create();
        $admin = User::factory()->admin()->create();
        $thread = QaThread::factory()->create();
        $reply = QaReply::factory()->forThread($thread)->byUser($author)->create();

        $draftCert = Certification::factory()->draft()->create();
        $draftThread = QaThread::factory()->forCertification($draftCert)->create();
        $draftReply = QaReply::factory()->forThread($draftThread)->byUser($author)->create();

        $payload = ['body' => 'Hack Reply'];

        $this->actingAs($other)->get(route('qa-board.replies.edit', [$thread, $reply]))->assertForbidden();
        $this->actingAs($other)->patch(route('qa-board.replies.update', [$thread, $reply]), $payload)->assertForbidden();
        $this->actingAs($admin)->patch(route('qa-board.replies.update', [$thread, $reply]), $payload)->assertForbidden();
        $this->actingAs($author)->patch(route('qa-board.replies.update', [$draftThread, $draftReply]), $payload)->assertForbidden();
    }
}
