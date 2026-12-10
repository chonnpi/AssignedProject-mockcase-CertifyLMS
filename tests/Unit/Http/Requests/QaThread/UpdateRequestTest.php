<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Requests\QaThread;

use App\Models\Certification;
use App\Models\QaThread;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * 質問スレッド更新 UpdateRequest のバリデーション検証。
 * title / body の必須・文字数制限と、route('thread') 解決を含む authorize の投稿者本人通過 / 他人・非公開資格不通過を検証する。
 */
class UpdateRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_validation_passes_with_valid_payload(): void
    {
        // Arrange
        $author = User::factory()->student()->inProgress()->create();
        $thread = QaThread::factory()->byUser($author)->create();

        // Act
        $response = $this->actingAs($author)->patch(route('qa-board.update', $thread), [
            'title' => '更新後のタイトル',
            'body' => '更新後の本文',
        ]);

        // Assert
        $response->assertSessionDoesntHaveErrors();
        $this->assertDatabaseHas('qa_threads', ['id' => $thread->id, 'title' => '更新後のタイトル']);
    }

    public function test_certification_id_is_ignored_on_update(): void
    {
        // Arrange
        $author = User::factory()->student()->inProgress()->create();
        $originalCert = Certification::factory()->published()->create();
        $otherCert = Certification::factory()->published()->create();
        $thread = QaThread::factory()->byUser($author)->forCertification($originalCert)->create();

        // Act
        $response = $this->actingAs($author)->patch(route('qa-board.update', $thread), [
            'certification_id' => $otherCert->id,
            'title' => '更新後のタイトル',
            'body' => '更新後の本文',
        ]);

        // Assert
        $response->assertSessionDoesntHaveErrors();
        $this->assertDatabaseHas('qa_threads', [
            'id' => $thread->id,
            'certification_id' => $originalCert->id,
        ]);
    }

    #[DataProvider('invalidPayloads')]
    public function test_validation_fails(array $overrides, string $expectedErrorField): void
    {
        // Arrange
        $author = User::factory()->student()->inProgress()->create();
        $thread = QaThread::factory()->byUser($author)->create();
        $payload = array_merge([
            'title' => 'タイトル',
            'body' => '本文',
        ], $overrides);

        // Act
        $response = $this->actingAs($author)->patchJson(route('qa-board.update', $thread), $payload);

        // Assert
        $response->assertStatus(422);
        $response->assertJsonValidationErrors($expectedErrorField);
    }

    public function test_authorize_returns_false_for_non_author_or_unpublished_certification(): void
    {
        // Arrange
        $author = User::factory()->student()->inProgress()->create();
        $otherStudent = User::factory()->student()->inProgress()->create();
        $thread = QaThread::factory()->byUser($author)->create();

        $draftCert = Certification::factory()->draft()->create();
        $draftThread = QaThread::factory()->byUser($author)->forCertification($draftCert)->create();

        // Act & Assert
        $this->actingAs($otherStudent)
            ->patchJson(route('qa-board.update', $thread), ['title' => '上書き', 'body' => '上書き'])
            ->assertForbidden();

        $this->actingAs($author)
            ->patchJson(route('qa-board.update', $draftThread), ['title' => '上書き', 'body' => '上書き'])
            ->assertForbidden();
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function invalidPayloads(): array
    {
        return [
            'title 未指定で 422' => [['title' => ''], 'title'],
            'title 201 文字で 422' => [['title' => str_repeat('a', 201)], 'title'],
            'body 未指定で 422' => [['body' => ''], 'body'],
            'body 5001 文字で 422' => [['body' => str_repeat('b', 5001)], 'body'],
        ];
    }
}
