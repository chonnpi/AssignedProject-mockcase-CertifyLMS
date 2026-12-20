<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Plan;

use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_plan_detail_and_enrolled_users(): void
    {
        $admin = User::factory()->admin()->create();
        $plan = Plan::factory()->create([
            'name' => 'スタンダード3ヶ月プラン',
            'duration_days' => 90,
            'default_meeting_quota' => 12,
        ]);
        User::factory()->student()->create([
            'name' => '受講生太郎',
            'plan_id' => $plan->id,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.plans.show', $plan));

        $response->assertOk();
        $response->assertViewIs('plan.management.show');
        $response->assertViewHas('plan');
        $response->assertSee('スタンダード3ヶ月プラン');
        $response->assertSee('受講生太郎');
    }

    public function test_student_and_coach_cannot_view_plan_detail(): void
    {
        $student = User::factory()->student()->create();
        $coach = User::factory()->coach()->create();
        $plan = Plan::factory()->create();

        $this->actingAs($student)->get(route('admin.plans.show', $plan))->assertForbidden();
        $this->actingAs($coach)->get(route('admin.plans.show', $plan))->assertForbidden();
    }
}
