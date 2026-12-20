<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Plan;

use App\Enums\PlanStatus;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_plan_list_in_sort_order_with_users_count(): void
    {
        $admin = User::factory()->admin()->create();
        $second = Plan::factory()->create(['name' => 'Second Plan', 'sort_order' => 2]);
        $first = Plan::factory()->create(['name' => 'First Plan', 'sort_order' => 1]);
        User::factory()->student()->count(2)->create(['plan_id' => $first->id]);

        $response = $this->actingAs($admin)->get(route('admin.plans.index'));

        $response->assertOk();
        $response->assertViewIs('plan.management.index');
        $response->assertViewHas(['plans', 'keyword', 'status']);
        $response->assertSeeInOrder(['First Plan', 'Second Plan']);
        $response->assertSee('2 名');
    }

    public function test_student_and_coach_cannot_access_admin_plans_index(): void
    {
        $student = User::factory()->student()->create();
        $coach = User::factory()->coach()->create();

        $this->actingAs($student)->get(route('admin.plans.index'))->assertForbidden();
        $this->actingAs($coach)->get(route('admin.plans.index'))->assertForbidden();
    }

    public function test_keyword_filter_matches_name_only(): void
    {
        $admin = User::factory()->admin()->create();
        Plan::factory()->create(['name' => '1ヶ月短期プラン', 'description' => '通常説明']);
        Plan::factory()->create(['name' => '3ヶ月標準プラン', 'description' => '1ヶ月短期プランの内容を含む']);

        $response = $this->actingAs($admin)->get(route('admin.plans.index', ['keyword' => '1ヶ月短期']));

        $response->assertOk();
        $response->assertSee('1ヶ月短期プラン');
        $response->assertDontSee('3ヶ月標準プラン');
    }

    public function test_status_filter_returns_only_matching_status(): void
    {
        $admin = User::factory()->admin()->create();
        Plan::factory()->create(['name' => 'Draft Plan', 'status' => PlanStatus::Draft]);
        Plan::factory()->create(['name' => 'Published Plan', 'status' => PlanStatus::Published]);
        Plan::factory()->create(['name' => 'Archived Plan', 'status' => PlanStatus::Archived]);

        $response = $this->actingAs($admin)->get(route('admin.plans.index', [
            'status' => PlanStatus::Published->value,
        ]));

        $response->assertOk();
        $response->assertSee('Published Plan');
        $response->assertDontSee('Draft Plan');
        $response->assertDontSee('Archived Plan');
    }

    public function test_paginates_20_per_page(): void
    {
        $admin = User::factory()->admin()->create();
        Plan::factory()->count(22)->create();

        $response = $this->actingAs($admin)->get(route('admin.plans.index'));

        $response->assertOk();
        $plans = $response->viewData('plans');
        $this->assertSame(20, $plans->perPage());
        $this->assertSame(22, $plans->total());
    }
}
