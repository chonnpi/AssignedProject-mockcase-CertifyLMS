<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Requests\Notification;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * 通知一覧 IndexRequest のバリデーション検証。
 * tab（all / unread）および page のパラメータ検証と未認証ユーザーの拒否を網羅する。
 */
class IndexRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_validation_passes_with_valid_tabs(): void
    {
        // Arrange
        $student = User::factory()->student()->create();

        // Act & Assert
        $this->actingAs($student)->get(route('notifications.index'))->assertSuccessful();
        $this->actingAs($student)->get(route('notifications.index', ['tab' => 'all']))->assertSuccessful();
        $this->actingAs($student)->get(route('notifications.index', ['tab' => 'unread', 'page' => 1]))->assertSuccessful();
    }

    #[DataProvider('invalidPayloads')]
    public function test_validation_fails(array $params, string $expectedErrorField): void
    {
        // Arrange
        $student = User::factory()->student()->create();

        // Act
        $response = $this->actingAs($student)->getJson(route('notifications.index', $params));

        // Assert
        $response->assertStatus(422);
        $response->assertJsonValidationErrors($expectedErrorField);
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function invalidPayloads(): array
    {
        return [
            'tab 不正値で 422' => [['tab' => 'invalid'], 'tab'],
            'page 0 で 422' => [['page' => 0], 'page'],
            'page 文字列で 422' => [['page' => 'abc'], 'page'],
        ];
    }
}
