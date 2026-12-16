<?php

declare(strict_types=1);

namespace Tests\Feature\Http\MeetingPack;

use App\Enums\MeetingPackStatus;
use App\Models\MeetingPack;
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
            ->get(route('admin.meeting-packs.create'))
            ->assertOk()
            ->assertViewIs('meeting-pack.management.create');

        $payload = [
            'name' => '5回追加面談パック',
            'description' => '集中学習向けの追加パックです。',
            'meeting_count' => 5,
            'price' => 15000,
            'stripe_price_id' => 'price_test_12345',
            'sort_order' => 10,
        ];

        $response = $this->actingAs($admin)->post(route('admin.meeting-packs.store'), $payload);

        $plan = MeetingPack::query()->first();
        $this->assertNotNull($plan);
        $response->assertRedirect(route('admin.meeting-packs.show', $plan));
        $response->assertSessionHas('success', '面談パックを作成しました。');

        $this->assertDatabaseHas('meeting_packs', [
            'id' => $plan->id,
            'name' => '5回追加面談パック',
            'meeting_count' => 5,
            'price' => 15000,
            'stripe_price_id' => 'price_test_12345',
            'status' => MeetingPackStatus::Draft->value,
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
            'name' => '不正パック',
            'meeting_count' => 1,
            'price' => 3000,
        ];

        $this->actingAs($student)->get(route('admin.meeting-packs.create'))->assertForbidden();
        $this->actingAs($student)->post(route('admin.meeting-packs.store'), $payload)->assertForbidden();
        $this->actingAs($coach)->post(route('admin.meeting-packs.store'), $payload)->assertForbidden();
    }
}
