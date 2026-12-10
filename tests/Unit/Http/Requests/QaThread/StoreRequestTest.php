<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Requests\QaThread;

use App\Models\Certification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * 質問スレッド新規作成 StoreRequest のバリデーション検証。
 * 必須 certification_id (published exists) / title / body の組合せを valid + invalid で網羅し、
 * authorize は student のみ true を検証する。
 */
class StoreRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_validation_passes_with_valid_payload(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $certification = Certification::factory()->published()->create();

        // Act
        $response = $this->actingAs($student)->post(route('qa-board.store'), [
            'certification_id' => $certification->id,
            'title' => '過去問の計算問題について',
            'body' => '第3章の公式の使い分けが分かりません。',
        ]);

        // Assert
        $response->assertSessionDoesntHaveErrors();
        $response->assertStatus(302);
        $this->assertDatabaseHas('qa_threads', ['title' => '過去問の計算問題について']);
    }

    public function test_validation_fails_when_certification_is_not_published(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $draft = Certification::factory()->draft()->create();
        $archived = Certification::factory()->archived()->create();

        // Act & Assert
        $this->actingAs($student)
            ->postJson(route('qa-board.store'), [
                'certification_id' => $draft->id,
                'title' => 'タイトル',
                'body' => '本文',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('certification_id');

        $this->actingAs($student)
            ->postJson(route('qa-board.store'), [
                'certification_id' => $archived->id,
                'title' => 'タイトル',
                'body' => '本文',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('certification_id');
    }

    #[DataProvider('invalidPayloads')]
    public function test_validation_fails(array $overrides, string $expectedErrorField): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $certification = Certification::factory()->published()->create();
        $payload = array_merge([
            'certification_id' => $certification->id,
            'title' => 'Sample Title',
            'body' => 'Sample Body',
        ], $overrides);

        // Act
        $response = $this->actingAs($student)->postJson(route('qa-board.store'), $payload);

        // Assert
        $response->assertStatus(422);
        $response->assertJsonValidationErrors($expectedErrorField);
    }

    public function test_authorize_returns_false_for_non_student(): void
    {
        // Arrange
        $coach = User::factory()->coach()->inProgress()->create();
        $admin = User::factory()->admin()->create();
        $certification = Certification::factory()->published()->create();
        $payload = [
            'certification_id' => $certification->id,
            'title' => 'Sample',
            'body' => 'Sample Body',
        ];

        // Act & Assert
        $this->actingAs($coach)->postJson(route('qa-board.store'), $payload)->assertForbidden();
        $this->actingAs($admin)->postJson(route('qa-board.store'), $payload)->assertForbidden();
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function invalidPayloads(): array
    {
        return [
            'certification_id 未指定で 422' => [['certification_id' => ''], 'certification_id'],
            'certification_id 存在しない ulid で 422' => [['certification_id' => (string) Str::ulid()], 'certification_id'],
            'title 未指定で 422' => [['title' => ''], 'title'],
            'title 201 文字で 422' => [['title' => str_repeat('a', 201)], 'title'],
            'body 未指定で 422' => [['body' => ''], 'body'],
            'body 5001 文字で 422' => [['body' => str_repeat('b', 5001)], 'body'],
        ];
    }
}
