<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Requests\MeetingPack;

use App\Models\MeetingPack;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * 面談パック更新 UpdateRequest のバリデーション検証。
 * Store と同じ入力ルールを持つが route('plan') 解決を含む authorize の admin 通過 / non-admin 不通過を検証する。
 */
class UpdateRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_validation_passes_with_valid_payload(): void
    {
        // Arrange
        $admin = User::factory()->admin()->create();
        $plan = MeetingPack::factory()->create();

        // Act
        $response = $this->actingAs($admin)->patch(route('admin.meeting-packs.update', $plan), [
            'name' => '更新後の面談パック',
            'description' => '更新後の説明',
            'meeting_count' => 5,
            'price' => 14000,
            'stripe_price_id' => 'price_updated',
            'sort_order' => 2,
        ]);

        // Assert
        $response->assertSessionDoesntHaveErrors();
        $this->assertDatabaseHas('meeting_packs', ['id' => $plan->id, 'name' => '更新後の面談パック']);
    }

    #[DataProvider('invalidPayloads')]
    public function test_validation_fails(array $overrides, string $expectedErrorField): void
    {
        // Arrange
        $admin = User::factory()->admin()->create();
        $plan = MeetingPack::factory()->create();
        $payload = array_merge([
            'name' => 'パック名',
            'meeting_count' => 3,
            'price' => 9000,
        ], $overrides);

        // Act
        $response = $this->actingAs($admin)->patchJson(route('admin.meeting-packs.update', $plan), $payload);

        // Assert
        $response->assertStatus(422);
        $response->assertJsonValidationErrors($expectedErrorField);
    }

    public function test_authorize_returns_false_for_coach(): void
    {
        // Arrange
        $coach = User::factory()->coach()->create();
        $plan = MeetingPack::factory()->create();

        // Act
        $response = $this->actingAs($coach)->patchJson(route('admin.meeting-packs.update', $plan), [
            'name' => '上書き',
            'meeting_count' => 1,
            'price' => 3000,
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
            'name 未指定で 422' => [['name' => ''], 'name'],
            'name 101 文字で 422' => [['name' => str_repeat('a', 101)], 'name'],
            'meeting_count 0 で 422' => [['meeting_count' => 0], 'meeting_count'],
            'meeting_count 101 で 422' => [['meeting_count' => 101], 'meeting_count'],
            'price 負数で 422' => [['price' => -1], 'price'],
            'price 1000001 で 422' => [['price' => 1000001], 'price'],
        ];
    }
}
