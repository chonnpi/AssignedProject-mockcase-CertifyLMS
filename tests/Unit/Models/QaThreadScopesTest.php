<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Enums\QaThreadStatus;
use App\Models\Certification;
use App\Models\CertificationCoachAssignment;
use App\Models\QaThread;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class QaThreadScopesTest extends TestCase
{
    use RefreshDatabase;

    public function test_scope_visible_to_returns_only_published_threads_for_student(): void
    {
        $student = User::factory()->student()->create();
        $publishedA = Certification::factory()->published()->create();
        $publishedB = Certification::factory()->published()->create();
        $draft = Certification::factory()->draft()->create();

        $threadA = QaThread::factory()->forCertification($publishedA)->create();
        $threadB = QaThread::factory()->forCertification($publishedB)->create();
        QaThread::factory()->forCertification($draft)->create();

        $results = QaThread::query()->visibleTo($student)->get();

        $this->assertCount(2, $results);
        $this->assertTrue($results->contains($threadA));
        $this->assertTrue($results->contains($threadB));
    }

    public function test_scope_visible_to_returns_only_assigned_published_threads_for_coach(): void
    {
        $admin = User::factory()->admin()->create();
        $coach = User::factory()->coach()->create();
        $otherCoach = User::factory()->coach()->create();

        $assignedPublished = Certification::factory()->published()->create();
        CertificationCoachAssignment::create([
            'id' => (string) Str::ulid(),
            'certification_id' => $assignedPublished->id,
            'user_id' => $coach->id,
            'assigned_by_user_id' => $admin->id,
            'assigned_at' => now(),
        ]);

        $notAssignedPublished = Certification::factory()->published()->create();
        CertificationCoachAssignment::create([
            'id' => (string) Str::ulid(),
            'certification_id' => $notAssignedPublished->id,
            'user_id' => $otherCoach->id,
            'assigned_by_user_id' => $admin->id,
            'assigned_at' => now(),
        ]);

        $assignedDraft = Certification::factory()->draft()->create();
        CertificationCoachAssignment::create([
            'id' => (string) Str::ulid(),
            'certification_id' => $assignedDraft->id,
            'user_id' => $coach->id,
            'assigned_by_user_id' => $admin->id,
            'assigned_at' => now(),
        ]);

        $visibleThread = QaThread::factory()->forCertification($assignedPublished)->create();
        QaThread::factory()->forCertification($notAssignedPublished)->create();
        QaThread::factory()->forCertification($assignedDraft)->create();

        $results = QaThread::query()->visibleTo($coach)->get();

        $this->assertCount(1, $results);
        $this->assertTrue($results->first()->is($visibleThread));
    }

    public function test_scope_visible_to_excludes_unassigned_coach_certifications(): void
    {
        $admin = User::factory()->admin()->create();
        $coach = User::factory()->coach()->create();
        $cert = Certification::factory()->published()->create();

        CertificationCoachAssignment::create([
            'id' => (string) Str::ulid(),
            'certification_id' => $cert->id,
            'user_id' => $coach->id,
            'assigned_by_user_id' => $admin->id,
            'assigned_at' => now()->subDays(10),
            'unassigned_at' => now()->subDay(),
        ]);

        QaThread::factory()->forCertification($cert)->create();

        $results = QaThread::query()->visibleTo($coach)->get();

        $this->assertCount(0, $results);
    }

    public function test_scope_visible_to_returns_unpublished_threads_only_in_admin_context(): void
    {
        $admin = User::factory()->admin()->create();
        $published = Certification::factory()->published()->create();
        $draft = Certification::factory()->draft()->create();

        $publishedThread = QaThread::factory()->forCertification($published)->create();
        $draftThread = QaThread::factory()->forCertification($draft)->create();

        $normalResults = QaThread::query()->visibleTo($admin, false)->get();
        $this->assertCount(1, $normalResults);
        $this->assertTrue($normalResults->first()->is($publishedThread));

        $adminResults = QaThread::query()->visibleTo($admin, true)->get();
        $this->assertCount(2, $adminResults);
        $this->assertTrue($adminResults->contains($publishedThread));
        $this->assertTrue($adminResults->contains($draftThread));
    }

    public function test_scope_filter_matches_status_certification_and_keyword(): void
    {
        $certA = Certification::factory()->published()->create();
        $certB = Certification::factory()->published()->create();

        $hitTitle = QaThread::factory()
            ->forCertification($certA)
            ->unresolved()
            ->create(['title' => 'Foo Question', 'body' => 'Normal body']);

        $hitBody = QaThread::factory()
            ->forCertification($certA)
            ->unresolved()
            ->create(['title' => 'Normal title', 'body' => 'Contains Foo keyword']);

        QaThread::factory()
            ->forCertification($certA)
            ->resolved()
            ->create(['title' => 'Foo Resolved', 'body' => 'Foo body']);

        QaThread::factory()
            ->forCertification($certB)
            ->unresolved()
            ->create(['title' => 'Foo Other Cert', 'body' => 'Foo body']);

        $filtered = QaThread::query()
            ->filter([
                'status' => QaThreadStatus::Unresolved->value,
                'certification_id' => $certA->id,
                'keyword' => 'Foo',
            ])
            ->get();

        $this->assertCount(2, $filtered);
        $this->assertTrue($filtered->contains($hitTitle));
        $this->assertTrue($filtered->contains($hitBody));

        $empty = QaThread::query()->filter([])->get();
        $this->assertCount(4, $empty);
    }
}
