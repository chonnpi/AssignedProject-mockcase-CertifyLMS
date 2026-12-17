<?php

declare(strict_types=1);

namespace Tests\Feature\Http\MeetingPack;

use App\Enums\MeetingPackStatus;
use App\Models\MeetingPack;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArchiveTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_archives_published_meeting_pack(): void
    {
        $admin = User::factory()->admin()->create();
        $plan = MeetingPack::factory()->create(['status' => MeetingPackStatus::Published]);

        $response = $this->actingAs($admin)->post(route('admin.meeting-packs.archive', $plan));

        $response->assertRedirect(route('admin.meeting-packs.show', $plan));
        $response->assertSessionHas('success', '面談パックをアーカイブしました。');
        $this->assertSame('archived', $plan->fresh()->status->value);
    }

    public function test_cannot_archive_draft_or_already_archived(): void
    {
        $admin = User::factory()->admin()->create();
        $draft = MeetingPack::factory()->create(['status' => MeetingPackStatus::Draft]);
        $archived = MeetingPack::factory()->create(['status' => MeetingPackStatus::Archived]);

        $this->actingAs($admin)->postJson(route('admin.meeting-packs.archive', $draft))->assertStatus(409);
        $this->actingAs($admin)->postJson(route('admin.meeting-packs.archive', $archived))->assertStatus(409);
    }

    public function test_student_and_coach_cannot_archive(): void
    {
        $student = User::factory()->student()->create();
        $coach = User::factory()->coach()->create();
        $plan = MeetingPack::factory()->create(['status' => MeetingPackStatus::Published]);

        $this->actingAs($student)->post(route('admin.meeting-packs.archive', $plan))->assertForbidden();
        $this->actingAs($coach)->post(route('admin.meeting-packs.archive', $plan))->assertForbidden();
    }
}
