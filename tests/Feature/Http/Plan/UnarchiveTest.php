<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Plan;

use App\Enums\PlanStatus;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnarchiveTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_unarchives_archived_plan_to_draft(): void
    {
        $admin = User::factory()->admin()->create();
        $plan = Plan::factory()->create(['status' => PlanStatus::Archived]);

        $response = $this->actingAs($admin)->post(route('admin.plans.unarchive', $plan));

        $response->assertRedirect(route('admin.plans.show', $plan));
        $response->assertSessionHas('success', 'プランを下書きに戻しました。');
        $this->assertSame('draft', $plan->fresh()->status->value);
    }

    public function test_cannot_unarchive_draft_or_published(): void
    {
        $admin = User::factory()->admin()->create();
        $draft = Plan::factory()->create(['status' => PlanStatus::Draft]);
        $published = Plan::factory()->create(['status' => PlanStatus::Published]);

        $this->actingAs($admin)->postJson(route('admin.plans.unarchive', $draft))->assertStatus(409);
        $this->actingAs($admin)->postJson(route('admin.plans.unarchive', $published))->assertStatus(409);
    }

    public function test_student_and_coach_cannot_unarchive(): void
    {
        $student = User::factory()->student()->create();
        $coach = User::factory()->coach()->create();
        $plan = Plan::factory()->create(['status' => PlanStatus::Archived]);

        $this->actingAs($student)->post(route('admin.plans.unarchive', $plan))->assertForbidden();
        $this->actingAs($coach)->post(route('admin.plans.unarchive', $plan))->assertForbidden();
    }
}
