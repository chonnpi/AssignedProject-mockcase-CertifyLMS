<?php

declare(strict_types=1);

namespace Tests\Feature\Http\MeetingPack;

use App\Enums\MeetingPackStatus;
use App\Models\MeetingPack;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnarchiveTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_unarchives_archived_meeting_pack_to_draft(): void
    {
        $admin = User::factory()->admin()->create();
        $plan = MeetingPack::factory()->create(['status' => MeetingPackStatus::Archived]);

        $response = $this->actingAs($admin)->post(route('admin.meeting-packs.unarchive', $plan));

        $response->assertRedirect(route('admin.meeting-packs.show', $plan));
        $response->assertSessionHas('success', '面談パックを下書きに戻しました。');
        $this->assertSame('draft', $plan->fresh()->status->value);
    }

    public function test_cannot_unarchive_draft_or_published(): void
    {
        $admin = User::factory()->admin()->create();
        $draft = MeetingPack::factory()->create(['status' => MeetingPackStatus::Draft]);
        $published = MeetingPack::factory()->create(['status' => MeetingPackStatus::Published]);

        $this->actingAs($admin)->postJson(route('admin.meeting-packs.unarchive', $draft))->assertStatus(409);
        $this->actingAs($admin)->postJson(route('admin.meeting-packs.unarchive', $published))->assertStatus(409);
    }

    public function test_student_and_coach_cannot_unarchive(): void
    {
        $student = User::factory()->student()->create();
        $coach = User::factory()->coach()->create();
        $plan = MeetingPack::factory()->create(['status' => MeetingPackStatus::Archived]);

        $this->actingAs($student)->post(route('admin.meeting-packs.unarchive', $plan))->assertForbidden();
        $this->actingAs($coach)->post(route('admin.meeting-packs.unarchive', $plan))->assertForbidden();
    }
}
