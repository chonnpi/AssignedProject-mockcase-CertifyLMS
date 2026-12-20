<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Plan;

use App\Enums\PlanStatus;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublishTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_publishes_draft_plan(): void
    {
        $admin = User::factory()->admin()->create();
        $plan = Plan::factory()->create(['status' => PlanStatus::Draft]);

        $response = $this->actingAs($admin)->post(route('admin.plans.publish', $plan));

        $response->assertRedirect(route('admin.plans.show', $plan));
        $response->assertSessionHas('success', 'プランを公開しました。');
        $this->assertSame('published', $plan->fresh()->status->value);
    }

    public function test_cannot_publish_already_published_or_archived(): void
    {
        $admin = User::factory()->admin()->create();
        $published = Plan::factory()->create(['status' => PlanStatus::Published]);
        $archived = Plan::factory()->create(['status' => PlanStatus::Archived]);

        $this->actingAs($admin)->postJson(route('admin.plans.publish', $published))->assertStatus(409);
        $this->actingAs($admin)->postJson(route('admin.plans.publish', $archived))->assertStatus(409);
    }

    public function test_student_and_coach_cannot_publish(): void
    {
        $student = User::factory()->student()->create();
        $coach = User::factory()->coach()->create();
        $plan = Plan::factory()->create(['status' => PlanStatus::Draft]);

        $this->actingAs($student)->post(route('admin.plans.publish', $plan))->assertForbidden();
        $this->actingAs($coach)->post(route('admin.plans.publish', $plan))->assertForbidden();
    }
}
