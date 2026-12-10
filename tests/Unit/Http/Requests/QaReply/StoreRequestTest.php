<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Requests\QaReply;

use App\Models\Certification;
use App\Models\CertificationCoachAssignment;
use App\Models\QaThread;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * 質問スレッド回答新規投稿 StoreRequest のバリデーション検証。
 * body の必須・5000文字制限と、authorize の受講生・担当コーチ通過 / 担当外コーチ・管理者不通過を検証する。
 */
class StoreRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_validation_passes_with_valid_payload(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $thread = QaThread::factory()->create();

        // Act
        $response = $this->actingAs($student)->post(route('qa-board.replies.store', $thread), [
            'body' => '回答本文です。',
        ]);

        // Assert
        $response->assertSessionDoesntHaveErrors();
        $response->assertStatus(302);
        $this->assertDatabaseHas('qa_replies', ['qa_thread_id' => $thread->id, 'body' => '回答本文です。']);
    }

    #[DataProvider('invalidPayloads')]
    public function test_validation_fails(array $overrides, string $expectedErrorField): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $thread = QaThread::factory()->create();
        $payload = array_merge([
            'body' => '回答本文',
        ], $overrides);

        // Act
        $response = $this->actingAs($student)->postJson(route('qa-board.replies.store', $thread), $payload);

        // Assert
        $response->assertStatus(422);
        $response->assertJsonValidationErrors($expectedErrorField);
    }

    public function test_authorize_returns_false_for_unassigned_coach_and_admin(): void
    {
        // Arrange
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

        // Act & Assert
        $this->actingAs($unassignedCoach)
            ->postJson(route('qa-board.replies.store', $thread), ['body' => '回答'])
            ->assertForbidden();

        $this->actingAs($admin)
            ->postJson(route('qa-board.replies.store', $thread), ['body' => '回答'])
            ->assertForbidden();
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function invalidPayloads(): array
    {
        return [
            'body 未指定で 422' => [['body' => ''], 'body'],
            'body 5001 文字で 422' => [['body' => str_repeat('a', 5001)], 'body'],
        ];
    }
}
