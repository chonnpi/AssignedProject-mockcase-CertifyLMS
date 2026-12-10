<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Enums\QaThreadStatus;
use App\Models\Certification;
use App\Models\QaReply;
use App\Models\QaThread;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * QaThread モデルのリレーション・Cast を検証する Unit テスト。
 * 主要 3 リレーション (user / certification / replies) + 2 cast (status enum + resolved_at datetime) を網羅する。
 * scope (visibleTo / filter) は QaThreadScopesTest が担当するため本ファイルでは扱わない。
 */
class QaThreadTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_relation_returns_author(): void
    {
        // Arrange
        $author = User::factory()->student()->create();
        $thread = QaThread::factory()->byUser($author)->create();

        // Act
        $relationUser = $thread->user;

        // Assert
        $this->assertTrue($relationUser->is($author));
    }

    public function test_certification_relation_returns_parent_certification(): void
    {
        // Arrange
        $cert = Certification::factory()->published()->create();
        $thread = QaThread::factory()->forCertification($cert)->create();

        // Act
        $parent = $thread->certification;

        // Assert
        $this->assertTrue($parent->is($cert));
    }

    public function test_replies_relation_returns_attached_replies_in_created_at_order(): void
    {
        // Arrange
        $thread = QaThread::factory()->create();
        $laterReply = QaReply::factory()->forThread($thread)->create(['created_at' => now()]);
        $earlierReply = QaReply::factory()->forThread($thread)->create(['created_at' => now()->subHour()]);
        QaReply::factory()->create(); // 他スレッドの reply、混入しないはず

        // Act
        $replies = $thread->replies;

        // Assert
        $this->assertCount(2, $replies, '対象 thread の reply のみが取得されるはず');
        $this->assertSame([$earlierReply->id, $laterReply->id], $replies->pluck('id')->all(), '作成日時の昇順で取得されるはず');
    }

    public function test_status_cast_converts_to_enum(): void
    {
        // Arrange
        $thread = QaThread::factory()->resolved()->create();

        // Act
        $fresh = $thread->fresh();

        // Assert
        $this->assertInstanceOf(QaThreadStatus::class, $fresh->status, 'status は QaThreadStatus enum にキャストされるはず');
        $this->assertSame(QaThreadStatus::Resolved, $fresh->status);
    }

    public function test_resolved_at_cast_returns_carbon(): void
    {
        // Arrange
        $thread = QaThread::factory()->resolved()->create();

        // Act
        $fresh = $thread->fresh();

        // Assert
        $this->assertInstanceOf(Carbon::class, $fresh->resolved_at);
    }
}
