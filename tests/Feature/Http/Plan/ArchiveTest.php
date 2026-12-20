<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Plan;

use App\Enums\PlanStatus;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArchiveTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_archives_published_plan(): void
    {
        $admin = User::factory()->admin()->create();
        $plan = Plan::factory()->create(['status' => PlanStatus::Published]);

        $response = $this->actingAs($admin)->post(route('admin.plans.archive', $plan));

        $response->assertRedirect(route('admin.plans.show', $plan));
        $response->assertSessionHas('success', 'プランをアーカイブしました。');
        $this->assertSame('archived', $plan->fresh()->status->value);
    }

    public function test_cannot_archive_draft_or_already_archived(): void
    {
        $admin = User::factory()->admin()->create();
        $draft = Plan::factory()->create(['status' => PlanStatus::Draft]);
        $archived = Plan::factory()->create(['status' => PlanStatus::Archived]);

        $this->actingAs($admin)->postJson(route('admin.plans.archive', $draft))->assertStatus(409);
        $this->actingAs($admin)->postJson(route('admin.plans.archive', $archived))->assertStatus(409);
    }

    public function test_student_and_coach_cannot_archive(): void
    {
        $student = User::factory()->student()->create();
        $coach = User::factory()->coach()->create();
        $plan = Plan::factory()->create(['status' => PlanStatus::Published]);

        $this->actingAs($student)->post(route('admin.plans.archive', $plan))->assertForbidden();
        $this->actingAs($coach)->post(route('admin.plans.archive', $plan))->assertForbidden();
    }
}
