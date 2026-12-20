<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Plan;

use App\Enums\PlanStatus;
use App\Models\Plan;
use App\Models\User;
use App\Models\UserPlanLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DestroyTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_delete_draft_plan_without_users_or_logs(): void
    {
        $admin = User::factory()->admin()->create();
        $draft = Plan::factory()->create(['status' => PlanStatus::Draft]);

        $response = $this->actingAs($admin)->delete(route('admin.plans.destroy', $draft));

        $response->assertRedirect(route('admin.plans.index'));
        $response->assertSessionHas('success', 'プランを削除しました。');
        $this->assertDatabaseMissing('plans', ['id' => $draft->id]);
    }

    public function test_cannot_delete_published_or_archived_plan(): void
    {
        $admin = User::factory()->admin()->create();
        $published = Plan::factory()->create(['status' => PlanStatus::Published]);
        $archived = Plan::factory()->create(['status' => PlanStatus::Archived]);

        $this->actingAs($admin)->delete(route('admin.plans.destroy', $published))->assertForbidden();
        $this->actingAs($admin)->delete(route('admin.plans.destroy', $archived))->assertForbidden();

        $this->assertDatabaseHas('plans', ['id' => $published->id]);
        $this->assertDatabaseHas('plans', ['id' => $archived->id]);
    }

    public function test_cannot_delete_draft_plan_when_users_or_logs_exist(): void
    {
        $admin = User::factory()->admin()->create();
        $draftWithUser = Plan::factory()->create(['status' => PlanStatus::Draft]);
        User::factory()->student()->create(['plan_id' => $draftWithUser->id]);

        $draftWithLog = Plan::factory()->create(['status' => PlanStatus::Draft]);
        $student = User::factory()->student()->create();
        UserPlanLog::factory()->create([
            'user_id' => $student->id,
            'plan_id' => $draftWithLog->id,
        ]);

        $this->actingAs($admin)->delete(route('admin.plans.destroy', $draftWithUser))->assertForbidden();
        $this->actingAs($admin)->delete(route('admin.plans.destroy', $draftWithLog))->assertForbidden();

        $this->assertDatabaseHas('plans', ['id' => $draftWithUser->id]);
        $this->assertDatabaseHas('plans', ['id' => $draftWithLog->id]);
    }

    public function test_student_and_coach_cannot_delete(): void
    {
        $student = User::factory()->student()->create();
        $coach = User::factory()->coach()->create();
        $draft = Plan::factory()->create(['status' => PlanStatus::Draft]);

        $this->actingAs($student)->delete(route('admin.plans.destroy', $draft))->assertForbidden();
        $this->actingAs($coach)->delete(route('admin.plans.destroy', $draft))->assertForbidden();
    }
}
