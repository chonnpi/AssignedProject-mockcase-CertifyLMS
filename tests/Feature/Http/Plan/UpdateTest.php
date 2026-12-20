<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Plan;

use App\Enums\PlanStatus;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_edit_form_and_update_plan(): void
    {
        $admin = User::factory()->admin()->create();
        $plan = Plan::factory()->create([
            'name' => 'Old Plan Name',
            'duration_days' => 30,
            'default_meeting_quota' => 4,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.plans.edit', $plan))
            ->assertOk()
            ->assertViewIs('plan.management.edit')
            ->assertViewHas('plan');

        $payload = [
            'name' => 'New Plan Name',
            'description' => '更新後の説明文',
            'duration_days' => 60,
            'default_meeting_quota' => 8,
            'sort_order' => 5,
        ];

        $response = $this->actingAs($admin)->put(route('admin.plans.update', $plan), $payload);

        $response->assertRedirect(route('admin.plans.show', $plan));
        $response->assertSessionHas('success', 'プランを更新しました。');

        $this->assertDatabaseHas('plans', [
            'id' => $plan->id,
            'name' => 'New Plan Name',
            'duration_days' => 60,
            'default_meeting_quota' => 8,
            'sort_order' => 5,
            'updated_by_user_id' => $admin->id,
        ]);
    }

    public function test_status_is_unchanged_even_if_payload_includes_status(): void
    {
        $admin = User::factory()->admin()->create();
        $plan = Plan::factory()->create(['status' => PlanStatus::Published]);

        $payload = [
            'name' => $plan->name,
            'duration_days' => $plan->duration_days,
            'default_meeting_quota' => $plan->default_meeting_quota,
            'status' => PlanStatus::Draft->value,
        ];

        $this->actingAs($admin)->put(route('admin.plans.update', $plan), $payload);

        $this->assertSame('published', $plan->fresh()->status->value);
    }

    public function test_student_and_coach_cannot_update(): void
    {
        $student = User::factory()->student()->create();
        $coach = User::factory()->coach()->create();
        $plan = Plan::factory()->create();

        $payload = [
            'name' => 'Hack',
            'duration_days' => 30,
            'default_meeting_quota' => 4,
        ];

        $this->actingAs($student)->get(route('admin.plans.edit', $plan))->assertForbidden();
        $this->actingAs($student)->put(route('admin.plans.update', $plan), $payload)->assertForbidden();
        $this->actingAs($coach)->put(route('admin.plans.update', $plan), $payload)->assertForbidden();
    }
}
