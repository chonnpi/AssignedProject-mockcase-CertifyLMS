<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * アプリ内通知テーブル（Laravel 標準 DatabaseNotification 用）。受講生・コーチ宛の業務通知を保持する。
 *
 * notifiable は User（ULID 主キー）とのポリモーフィック関連のため ulidMorphs を採用する。
 * read_at が NULL のレコードを未読として扱い、通知ペイロード（title / body / action_url 等）は data に JSON 格納する。
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->ulidMorphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
