<?php

declare(strict_types=1);

namespace Tests\Feature\Http\QaThread;

use App\Enums\QaThreadStatus;
use App\Models\Certification;
use App\Models\CertificationCoachAssignment;
use App\Models\QaThread;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class IndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_view_published_threads_in_newest_order(): void
    {
        $student = User::factory()->student()->inProgress()->create();
        $publishedCert = Certification::factory()->published()->create();
        $draftCert = Certification::factory()->draft()->create();

        QaThread::factory()
            ->forCertification($publishedCert)
            ->create(['title' => 'Older Thread', 'created_at' => now()->subDays(2)]);

        QaThread::factory()
            ->forCertification($publishedCert)
            ->create(['title' => 'Newer Thread', 'created_at' => now()->subHour()]);

        QaThread::factory()
            ->forCertification($draftCert)
            ->create(['title' => 'Hidden Draft Thread']);

        $response = $this->actingAs($student)->get(route('qa-board.index'));

        $response->assertOk();
        $response->assertViewIs('qa-thread.index');
        $response->assertViewHas(['threads', 'certifications', 'filters', 'publishedStatus']);
        $response->assertSeeInOrder(['Newer Thread', 'Older Thread']);
        $response->assertDontSee('Hidden Draft Thread');
    }

    public function test_coach_sees_only_assigned_published_threads(): void
    {
        $admin = User::factory()->admin()->create();
        $coach = User::factory()->coach()->inProgress()->create();
        $assigned = Certification::factory()->published()->create(['name' => 'Assigned Cert']);
        $unassigned = Certification::factory()->published()->create(['name' => 'Unassigned Cert']);

        CertificationCoachAssignment::create([
            'id' => (string) Str::ulid(),
            'certification_id' => $assigned->id,
            'user_id' => $coach->id,
            'assigned_by_user_id' => $admin->id,
            'assigned_at' => now(),
        ]);

        QaThread::factory()->forCertification($assigned)->create(['title' => 'My Assigned Thread']);
        QaThread::factory()->forCertification($unassigned)->create(['title' => 'Unassigned Thread']);

        $response = $this->actingAs($coach)->get(route('qa-board.index'));

        $response->assertOk();
        $response->assertSee('My Assigned Thread');
        $response->assertDontSee('Unassigned Thread');
    }

    public function test_admin_can_view_all_threads_including_unpublished_in_admin_route(): void
    {
        $admin = User::factory()->admin()->create();
        $published = Certification::factory()->published()->create();
        $draft = Certification::factory()->draft()->create();

        QaThread::factory()->forCertification($published)->create(['title' => 'Published Thread']);
        QaThread::factory()->forCertification($draft)->create(['title' => 'Draft Thread']);

        $response = $this->actingAs($admin)->get(route('admin.qa-board.index'));

        $response->assertOk();
        $response->assertViewIs('qa-thread.index');
        $response->assertSee('Published Thread');
        $response->assertSee('Draft Thread');
    }

    public function test_graduated_student_cannot_access_qa_board_index(): void
    {
        $graduated = User::factory()->student()->graduated()->create();

        $this->actingAs($graduated)
            ->get(route('qa-board.index'))
            ->assertForbidden();
    }

    public function test_keyword_filter_matches_title_and_body(): void
    {
        $student = User::factory()->student()->inProgress()->create();
        $cert = Certification::factory()->published()->create();

        QaThread::factory()->forCertification($cert)->create(['title' => 'Binary Search Tree', 'body' => 'Normal body']);
        QaThread::factory()->forCertification($cert)->create(['title' => 'Normal Title', 'body' => 'Contains Binary Search keyword']);
        QaThread::factory()->forCertification($cert)->create(['title' => 'Unrelated Question', 'body' => 'Other topic']);

        $response = $this->actingAs($student)->get(route('qa-board.index', ['keyword' => 'Binary Search']));

        $response->assertOk();
        $response->assertSee('Binary Search Tree');
        $response->assertSee('Normal Title');
        $response->assertDontSee('Unrelated Question');
    }

    public function test_status_and_certification_filters(): void
    {
        $student = User::factory()->student()->inProgress()->create();
        $certA = Certification::factory()->published()->create();
        $certB = Certification::factory()->published()->create();

        QaThread::factory()->forCertification($certA)->unresolved()->create(['title' => 'Match Unresolved CertA']);
        QaThread::factory()->forCertification($certA)->resolved()->create(['title' => 'Resolved CertA']);
        QaThread::factory()->forCertification($certB)->unresolved()->create(['title' => 'Unresolved CertB']);

        $response = $this->actingAs($student)->get(route('qa-board.index', [
            'status' => QaThreadStatus::Unresolved->value,
            'certification_id' => $certA->id,
        ]));

        $response->assertOk();
        $response->assertSee('Match Unresolved CertA');
        $response->assertDontSee('Resolved CertA');
        $response->assertDontSee('Unresolved CertB');
    }

    public function test_paginates_20_per_page(): void
    {
        $student = User::factory()->student()->inProgress()->create();
        $cert = Certification::factory()->published()->create();
        QaThread::factory()->forCertification($cert)->count(22)->create();

        $response = $this->actingAs($student)->get(route('qa-board.index'));

        $response->assertOk();
        $threads = $response->viewData('threads');
        $this->assertSame(20, $threads->perPage());
        $this->assertSame(22, $threads->total());
    }
}
