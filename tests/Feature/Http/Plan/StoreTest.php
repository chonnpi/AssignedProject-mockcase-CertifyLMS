<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Plan;

use App\Enums\PlanStatus;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_create_form_and_store_as_draft(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.plans.create'))
            ->assertOk()
            ->assertViewIs('plan.management.create');

        $payload = [
            'name' => '6ヶ月集中合格プラン',
            'description' => '長期サポート付きのプランです。',
            'duration_days' => 180,
            'default_meeting_quota' => 24,
            'sort_order' => 10,
        ];

        $response = $this->actingAs($admin)->post(route('admin.plans.store'), $payload);

        $plan = Plan::query()->first();
        $this->assertNotNull($plan);
        $response->assertRedirect(route('admin.plans.show', $plan));
        $response->assertSessionHas('success', 'プランを作成しました。');

        $this->assertDatabaseHas('plans', [
            'id' => $plan->id,
            'name' => '6ヶ月集中合格プラン',
            'duration_days' => 180,
            'default_meeting_quota' => 24,
            'status' => PlanStatus::Draft->value,
            'sort_order' => 10,
            'created_by_user_id' => $admin->id,
            'updated_by_user_id' => $admin->id,
        ]);
    }

    public function test_student_and_coach_cannot_access_create_or_store(): void
    {
        $student = User::factory()->student()->create();
        $coach = User::factory()->coach()->create();

        $payload = [
            'name' => '不正プラン',
            'duration_days' => 30,
            'default_meeting_quota' => 4,
        ];

        $this->actingAs($student)->get(route('admin.plans.create'))->assertForbidden();
        $this->actingAs($student)->post(route('admin.plans.store'), $payload)->assertForbidden();
        $this->actingAs($coach)->post(route('admin.plans.store'), $payload)->assertForbidden();
    }
}
