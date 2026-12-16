<?php

declare(strict_types=1);

namespace Tests\Feature\Http\MeetingPack;

use App\Models\MeetingPack;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_meeting_pack_detail(): void
    {
        $admin = User::factory()->admin()->create();
        $plan = MeetingPack::factory()->create([
            'name' => '3回スタンダードパック',
            'meeting_count' => 3,
            'price' => 9000,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.meeting-packs.show', $plan));

        $response->assertOk();
        $response->assertViewIs('meeting-pack.management.show');
        $response->assertViewHas('plan');
        $response->assertSee('3回スタンダードパック');
        $response->assertSee('9,000');
    }

    public function test_student_and_coach_cannot_view_meeting_pack_detail(): void
    {
        $student = User::factory()->student()->create();
        $coach = User::factory()->coach()->create();
        $plan = MeetingPack::factory()->create();

        $this->actingAs($student)->get(route('admin.meeting-packs.show', $plan))->assertForbidden();
        $this->actingAs($coach)->get(route('admin.meeting-packs.show', $plan))->assertForbidden();
    }
}
