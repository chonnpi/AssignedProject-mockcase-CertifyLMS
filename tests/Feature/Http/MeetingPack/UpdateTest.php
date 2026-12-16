<?php

declare(strict_types=1);

namespace Tests\Feature\Http\MeetingPack;

use App\Enums\MeetingPackStatus;
use App\Models\MeetingPack;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_edit_form_and_update_meeting_pack(): void
    {
        $admin = User::factory()->admin()->create();
        $plan = MeetingPack::factory()->create([
            'name' => 'Old Pack Name',
            'meeting_count' => 1,
            'price' => 3000,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.meeting-packs.edit', $plan))
            ->assertOk()
            ->assertViewIs('meeting-pack.management.edit')
            ->assertViewHas('plan');

        $payload = [
            'name' => 'New Pack Name',
            'description' => '更新後の説明文',
            'meeting_count' => 3,
            'price' => 8500,
            'stripe_price_id' => 'price_updated',
            'sort_order' => 5,
        ];

        $response = $this->actingAs($admin)->patch(route('admin.meeting-packs.update', $plan), $payload);

        $response->assertRedirect(route('admin.meeting-packs.show', $plan));
        $response->assertSessionHas('success', '面談パックを更新しました。');

        $this->assertDatabaseHas('meeting_packs', [
            'id' => $plan->id,
            'name' => 'New Pack Name',
            'meeting_count' => 3,
            'price' => 8500,
            'stripe_price_id' => 'price_updated',
            'sort_order' => 5,
            'updated_by_user_id' => $admin->id,
        ]);
    }

    public function test_status_is_unchanged_even_if_payload_includes_status(): void
    {
        $admin = User::factory()->admin()->create();
        $plan = MeetingPack::factory()->create(['status' => MeetingPackStatus::Published]);

        $payload = [
            'name' => $plan->name,
            'meeting_count' => $plan->meeting_count,
            'price' => $plan->price,
            'status' => MeetingPackStatus::Draft->value,
        ];

        $this->actingAs($admin)->patch(route('admin.meeting-packs.update', $plan), $payload);

        $this->assertSame('published', $plan->fresh()->status->value);
    }

    public function test_student_and_coach_cannot_update(): void
    {
        $student = User::factory()->student()->create();
        $coach = User::factory()->coach()->create();
        $plan = MeetingPack::factory()->create();

        $payload = [
            'name' => 'Hack',
            'meeting_count' => 1,
            'price' => 1000,
        ];

        $this->actingAs($student)->get(route('admin.meeting-packs.edit', $plan))->assertForbidden();
        $this->actingAs($student)->patch(route('admin.meeting-packs.update', $plan), $payload)->assertForbidden();
        $this->actingAs($coach)->patch(route('admin.meeting-packs.update', $plan), $payload)->assertForbidden();
    }
}
