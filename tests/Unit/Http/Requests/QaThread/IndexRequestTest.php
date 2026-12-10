<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Requests\QaThread;

use App\Enums\QaThreadStatus;
use App\Models\Certification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * 質問スレッド一覧 IndexRequest のバリデーション検証。
 * status / certification_id (exists) / keyword / page の nullable フィルタを網羅し、
 * authorize は student / coach の viewAny 通過 + 非受講ユーザーの不通過を検証する。
 */
class IndexRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_validation_passes_with_empty_filters(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();

        // Act
        $response = $this->actingAs($student)->get(route('qa-board.index'));

        // Assert
        $response->assertSuccessful();
    }

    public function test_validation_passes_with_all_filters_set(): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();
        $certification = Certification::factory()->published()->create();

        // Act
        $response = $this->actingAs($student)->get(route('qa-board.index', [
            'status' => QaThreadStatus::Unresolved->value,
            'certification_id' => $certification->id,
            'keyword' => '2分探索木',
            'page' => 1,
        ]));

        // Assert
        $response->assertSuccessful();
    }

    #[DataProvider('invalidFilterPayloads')]
    public function test_validation_fails(array $params, string $expectedErrorField): void
    {
        // Arrange
        $student = User::factory()->student()->inProgress()->create();

        // Act
        $response = $this->actingAs($student)->getJson(route('qa-board.index', $params));

        // Assert
        $response->assertStatus(422);
        $response->assertJsonValidationErrors($expectedErrorField);
    }

    public function test_authorize_returns_true_for_coach_and_admin_on_respective_routes(): void
    {
        // Arrange
        $coach = User::factory()->coach()->inProgress()->create();
        $admin = User::factory()->admin()->create();

        // Act & Assert
        $this->actingAs($coach)->get(route('qa-board.index'))->assertSuccessful();
        $this->actingAs($admin)->get(route('admin.qa-board.index'))->assertSuccessful();
        $this->actingAs($admin)->get(route('qa-board.index'))->assertForbidden();
    }

    public function test_graduated_student_cannot_access(): void
    {
        // Arrange
        $graduated = User::factory()->student()->graduated()->create();

        // Act
        $response = $this->actingAs($graduated)->get(route('qa-board.index'));

        // Assert: active-learning Middleware で 403
        $response->assertForbidden();
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function invalidFilterPayloads(): array
    {
        return [
            'status 不正値で 422' => [['status' => 'unknown'], 'status'],
            'certification_id 不正 ulid で 422' => [['certification_id' => 'not-ulid'], 'certification_id'],
            'certification_id 存在しない ulid で 422' => [['certification_id' => (string) Str::ulid()], 'certification_id'],
            'keyword 101 文字で 422' => [['keyword' => str_repeat('a', 101)], 'keyword'],
            'page 0 で 422' => [['page' => 0], 'page'],
            'page 文字列で 422' => [['page' => 'abc'], 'page'],
        ];
    }
}
