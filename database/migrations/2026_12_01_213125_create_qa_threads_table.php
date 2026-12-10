<?php

declare(strict_types=1);

use App\Enums\QaThreadStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 公開型 Q&A 掲示板の質問スレッド。受講生が資格に紐づけて投稿する。
 *
 * status は QaThreadStatus(unresolved / resolved)で管理し、解決済への遷移時に resolved_at を記録する。
 * 論理削除は採用せず物理削除のみとし、スレッド削除時は配下の qa_replies もカスケード削除される。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qa_threads', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUlid('certification_id')->constrained('certifications')->cascadeOnDelete();
            $table->string('title', 200);
            $table->text('body');
            $table->string('status')->default(QaThreadStatus::Unresolved->value);
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['certification_id', 'status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('qa_threads');
    }
};
