<?php

declare(strict_types=1);

namespace Tests\Feature\Http\MeetingPack;

use App\Enums\MeetingPackStatus;
use App\Models\MeetingPack;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_meeting_pack_list_in_sort_order(): void
    {
        $admin = User::factory()->admin()->create();
        MeetingPack::factory()->create(['name' => 'Second Pack', 'sort_order' => 2]);
        MeetingPack::factory()->create(['name' => 'First Pack', 'sort_order' => 1]);

        $response = $this->actingAs($admin)->get(route('admin.meeting-packs.index'));

        $response->assertOk();
        $response->assertViewIs('meeting-pack.management.index');
        $response->assertViewHas(['plans', 'keyword', 'status']);
        $response->assertSeeInOrder(['First Pack', 'Second Pack']);
    }

    public function test_student_and_coach_cannot_access_admin_meeting_packs_index(): void
    {
        $student = User::factory()->student()->create();
        $coach = User::factory()->coach()->create();

        $this->actingAs($student)->get(route('admin.meeting-packs.index'))->assertForbidden();
        $this->actingAs($coach)->get(route('admin.meeting-packs.index'))->assertForbidden();
    }

    public function test_keyword_filter_matches_name_only(): void
    {
        $admin = User::factory()->admin()->create();
        MeetingPack::factory()->create(['name' => '5回集中パック', 'description' => '通常説明']);
        MeetingPack::factory()->create(['name' => '10回マスターパック', 'description' => '5回集中パックの内容を含む']);

        $response = $this->actingAs($admin)->get(route('admin.meeting-packs.index', ['keyword' => '5回集中']));

        $response->assertOk();
        $response->assertSee('5回集中パック');
        $response->assertDontSee('10回マスターパック');
    }

    public function test_status_filter_returns_only_matching_status(): void
    {
        $admin = User::factory()->admin()->create();
        MeetingPack::factory()->create(['name' => 'Draft Pack', 'status' => MeetingPackStatus::Draft]);
        MeetingPack::factory()->create(['name' => 'Published Pack', 'status' => MeetingPackStatus::Published]);
        MeetingPack::factory()->create(['name' => 'Archived Pack', 'status' => MeetingPackStatus::Archived]);

        $response = $this->actingAs($admin)->get(route('admin.meeting-packs.index', [
            'status' => MeetingPackStatus::Published->value,
        ]));

        $response->assertOk();
        $response->assertSee('Published Pack');
        $response->assertDontSee('Draft Pack');
        $response->assertDontSee('Archived Pack');
    }

    public function test_paginates_20_per_page(): void
    {
        $admin = User::factory()->admin()->create();
        MeetingPack::factory()->count(22)->create();

        $response = $this->actingAs($admin)->get(route('admin.meeting-packs.index'));

        $response->assertOk();
        $plans = $response->viewData('plans');
        $this->assertSame(20, $plans->perPage());
        $this->assertSame(22, $plans->total());
    }
}
