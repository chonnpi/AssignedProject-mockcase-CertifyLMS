<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 質問スレッド(QaThread)に対する回答。受講生および担当コーチが投稿できる(管理者は投稿不可)。
 *
 * ベスト回答やネスト返信は持たず、スレッド配下にフラットな時系列で紐づく。
 * 論理削除は採用せず物理削除のみとする。
 */

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qa_replies', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('qa_thread_id')->constrained('qa_threads')->cascadeOnDelete();
            $table->foreignUlid('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();

            $table->index(['qa_thread_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('qa_replies');
    }
};
