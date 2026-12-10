<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Requests\QaReply;

use App\Models\QaReply;
use App\Models\QaThread;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * 質問スレッド回答更新 UpdateRequest のバリデーション検証。
 * body の必須・5000文字制限と、route('reply') 解決を含む authorize の投稿者本人通過 / 他人不通過を検証する。
 */
class UpdateRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_validation_passes_with_valid_payload(): void
    {
        // Arrange
        $author = User::factory()->student()->inProgress()->create();
        $thread = QaThread::factory()->create();
        $reply = QaReply::factory()->forThread($thread)->byUser($author)->create();

        // Act
        $response = $this->actingAs($author)->patch(route('qa-board.replies.update', [$thread, $reply]), [
            'body' => '更新後の回答本文',
        ]);

        // Assert
        $response->assertSessionDoesntHaveErrors();
        $this->assertDatabaseHas('qa_replies', ['id' => $reply->id, 'body' => '更新後の回答本文']);
    }

    #[DataProvider('invalidPayloads')]
    public function test_validation_fails(array $overrides, string $expectedErrorField): void
    {
        // Arrange
        $author = User::factory()->student()->inProgress()->create();
        $thread = QaThread::factory()->create();
        $reply = QaReply::factory()->forThread($thread)->byUser($author)->create();
        $payload = array_merge([
            'body' => '回答本文',
        ], $overrides);

        // Act
        $response = $this->actingAs($author)->patchJson(route('qa-board.replies.update', [$thread, $reply]), $payload);

        // Assert
        $response->assertStatus(422);
        $response->assertJsonValidationErrors($expectedErrorField);
    }

    public function test_authorize_returns_false_for_non_author(): void
    {
        // Arrange
        $author = User::factory()->student()->inProgress()->create();
        $other = User::factory()->student()->inProgress()->create();
        $thread = QaThread::factory()->create();
        $reply = QaReply::factory()->forThread($thread)->byUser($author)->create();

        // Act
        $response = $this->actingAs($other)->patchJson(route('qa-board.replies.update', [$thread, $reply]), [
            'body' => '上書き',
        ]);

        // Assert
        $response->assertForbidden();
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
