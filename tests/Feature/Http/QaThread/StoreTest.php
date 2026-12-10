<?php

declare(strict_types=1);

namespace Tests\Feature\Http\QaThread;

use App\Enums\QaThreadStatus;
use App\Models\Certification;
use App\Models\QaThread;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_view_create_form_with_only_published_certifications(): void
    {
        $student = User::factory()->student()->inProgress()->create();
        Certification::factory()->published()->create(['name' => 'Published Cert']);
        Certification::factory()->draft()->create(['name' => 'Draft Cert']);

        $response = $this->actingAs($student)->get(route('qa-board.create'));

        $response->assertOk();
        $response->assertViewIs('qa-thread.create');
        $response->assertViewHas('certifications');
        $response->assertSee('Published Cert');
        $response->assertDontSee('Draft Cert');
    }

    public function test_student_can_store_new_thread(): void
    {
        $student = User::factory()->student()->inProgress()->create();
        $cert = Certification::factory()->published()->create();

        $payload = [
            'certification_id' => $cert->id,
            'title' => '新規質問のタイトル',
            'body' => '新規質問の本文です。',
        ];

        $response = $this->actingAs($student)->post(route('qa-board.store'), $payload);

        $thread = QaThread::query()->first();
        $this->assertNotNull($thread);
        $response->assertRedirect(route('qa-board.show', $thread));
        $response->assertSessionHas('success', '質問を投稿しました。');

        $this->assertDatabaseHas('qa_threads', [
            'id' => $thread->id,
            'user_id' => $student->id,
            'certification_id' => $cert->id,
            'title' => '新規質問のタイトル',
            'body' => '新規質問の本文です。',
            'status' => QaThreadStatus::Unresolved->value,
        ]);
    }

    public function test_coach_and_admin_cannot_access_create_or_store(): void
    {
        $coach = User::factory()->coach()->inProgress()->create();
        $admin = User::factory()->admin()->create();
        $cert = Certification::factory()->published()->create();

        $payload = [
            'certification_id' => $cert->id,
            'title' => '不正投稿',
            'body' => '本文',
        ];

        $this->actingAs($coach)->get(route('qa-board.create'))->assertForbidden();
        $this->actingAs($coach)->post(route('qa-board.store'), $payload)->assertForbidden();
        $this->actingAs($admin)->post(route('qa-board.store'), $payload)->assertForbidden();
    }
}
