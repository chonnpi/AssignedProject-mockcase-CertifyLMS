<?php

declare(strict_types=1);

namespace Tests\Feature\Http\MeetingPack;

use App\Enums\MeetingPackStatus;
use App\Models\MeetingPack;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DestroyTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_delete_draft_and_archived_meeting_pack(): void
    {
        $admin = User::factory()->admin()->create();
        $draft = MeetingPack::factory()->create(['status' => MeetingPackStatus::Draft]);
        $archived = MeetingPack::factory()->create(['status' => MeetingPackStatus::Archived]);

        $response = $this->actingAs($admin)->delete(route('admin.meeting-packs.destroy', $draft));
        $response->assertRedirect(route('admin.meeting-packs.index'));
        $response->assertSessionHas('success', '面談パックを削除しました。');
        $this->assertDatabaseMissing('meeting_packs', ['id' => $draft->id]);

        $this->actingAs($admin)
            ->delete(route('admin.meeting-packs.destroy', $archived))
            ->assertRedirect(route('admin.meeting-packs.index'));
        $this->assertDatabaseMissing('meeting_packs', ['id' => $archived->id]);
    }

    public function test_cannot_delete_published_meeting_pack(): void
    {
        $admin = User::factory()->admin()->create();
        $published = MeetingPack::factory()->create(['status' => MeetingPackStatus::Published]);

        $this->actingAs($admin)
            ->delete(route('admin.meeting-packs.destroy', $published))
            ->assertForbidden();

        $this->assertDatabaseHas('meeting_packs', ['id' => $published->id]);
    }

    public function test_student_and_coach_cannot_delete(): void
    {
        $student = User::factory()->student()->create();
        $coach = User::factory()->coach()->create();
        $draft = MeetingPack::factory()->create(['status' => MeetingPackStatus::Draft]);

        $this->actingAs($student)->delete(route('admin.meeting-packs.destroy', $draft))->assertForbidden();
        $this->actingAs($coach)->delete(route('admin.meeting-packs.destroy', $draft))->assertForbidden();
    }
}
