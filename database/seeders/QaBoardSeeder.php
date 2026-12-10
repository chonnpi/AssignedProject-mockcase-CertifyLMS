<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\CertificationStatus;
use App\Enums\QaThreadStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Certification;
use App\Models\QaReply;
use App\Models\QaThread;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * 質問掲示板（S-B-01）の初期データを投入する Seeder。
 *
 * - 公開済の資格ごとに未解決・解決済を混在させたスレッドを散布
 * - 回答数（0件 / 数件）と作成日時をばらつかせる（絞り込み・並び順・ページネーション・削除の動作確認）
 * - 固定の受講生アカウントを投稿者にしたスレッドを用意（他の受講生たちが投稿した質問もたくさんある中に、固定の受講生が投稿した質問も複数混ぜて用意する）
 */
class QaBoardSeeder extends Seeder
{
    public function run(): void
    {
        $publishedCertifications = Certification::query()
            ->where('status', CertificationStatus::Published->value)
            ->orderBy('name')
            ->get();

        if ($publishedCertifications->isEmpty()) {
            return;
        }

        // UserSeeder の固定アカウントを取得
        $fixedStudent = User::query()
            ->where('email', 'student@certify-lms.test')
            ->first();

        $inProgressStudents = User::query()
            ->where('role', UserRole::Student->value)
            ->where('status', UserStatus::InProgress->value)
            ->orderBy('id')
            ->get();

        if ($fixedStudent === null) {
            $fixedStudent = $inProgressStudents->first();
        }

        if ($fixedStudent === null) {
            return;
        }

        $otherStudents = $inProgressStudents->where('id', '!=', $fixedStudent->id)->values();
        if ($otherStudents->isEmpty()) {
            $otherStudents = collect([$fixedStudent]);
        }

        $topics = [
            [
                'title' => '過去問の計算問題で公式の使い分けが分かりません',
                'body' => "テキスト第3章の例題までは理解できたのですが、過去問の応用問題になるとどの公式を当てはめればよいか迷います。\n問題文のどこに注目して判断すべきでしょうか？",
            ],
            [
                'title' => '模擬試験の合格ラインと復習の優先順位について',
                'body' => "先日初めて模擬試験を受けましたが、正答率が60%前後でした。\n本番まであと3週間ほどですが、苦手分野のテキスト読み直しと過去問周回のどちらを優先すべきでしょうか？",
            ],
            [
                'title' => '似た用語の定義の違いを整理したいです',
                'body' => "似たような専門用語が多く、選択肢でよく引っかかってしまいます。\n皆さんはどのように区別して覚えていますか？整理のコツがあれば教えてください。",
            ],
            [
                'title' => '長文シナリオ問題の時間配分のコツはありますか？',
                'body' => "長文のケーススタディ問題を読むのに時間がかかり、最後の数問が時間切れになってしまいました。\n設問を先に読むべきか、本文から読むべきかアドバイスをいただきたいです。",
            ],
            [
                'title' => '例外処理の設計パターンについて質問です',
                'body' => "演習問題の中で、どこまでを上位層に投げてどこで捕捉すべきか迷っています。\n試験で問われやすい判断基準を教えていただけますでしょうか。",
            ],
            [
                'title' => '平日の限られた時間での効率的な復習方法',
                'body' => "平日は1時間ほどしか学習時間が取れません。\nスキマ時間で定着させるための進め方があれば共有してほしいです。",
            ],
        ];

        $minuteOffset = 10;

        foreach ($publishedCertifications as $certIndex => $certification) {
            $coaches = $certification->coaches()->get();
            if ($coaches->isEmpty()) {
                $coaches = User::query()->where('role', UserRole::Coach->value)->get();
            }

            // 1. 固定受講生のスレッド（未解決・回答0件 → 編集/削除/解決マークの動作確認用）
            $createdAt1 = now()->subHours($minuteOffset)->subMinutes(15);
            $minuteOffset += 7;

            QaThread::query()->create([
                'user_id' => $fixedStudent->id,
                'certification_id' => $certification->id,
                'title' => "【{$certification->name}】{$topics[0]['title']}",
                'body' => $topics[0]['body'],
                'status' => QaThreadStatus::Unresolved->value,
                'resolved_at' => null,
                'created_at' => $createdAt1,
                'updated_at' => $createdAt1,
            ]);

            // 2. 固定受講生のスレッド（解決済・回答2件 → 未解決戻し・回答表示の確認用）
            $createdAt2 = now()->subDays($certIndex + 1)->subHours(4);
            $resolvedAt2 = $createdAt2->copy()->addHours(6);

            $fixedResolved = QaThread::query()->create([
                'user_id' => $fixedStudent->id,
                'certification_id' => $certification->id,
                'title' => "【{$certification->name}】{$topics[1]['title']}",
                'body' => $topics[1]['body'],
                'status' => QaThreadStatus::Resolved->value,
                'resolved_at' => $resolvedAt2,
                'created_at' => $createdAt2,
                'updated_at' => $resolvedAt2,
            ]);

            $this->createReplies($fixedResolved, $otherStudents, $coaches, $createdAt2, 2);

            // 3. 他受講生のスレッドを各資格に4件ずつ散布（未解決・解決済・回答0〜3件・日時分散）
            for ($i = 0; $i < 4; $i++) {
                $author = $otherStudents[($certIndex + $i) % $otherStudents->count()];
                $topic = $topics[($certIndex + $i + 2) % count($topics)];
                $isResolved = ($i % 2 === 1);
                $createdAt = now()->subDays($certIndex + $i + 1)->subHours(($i + 1) * 3);

                $thread = QaThread::query()->create([
                    'user_id' => $author->id,
                    'certification_id' => $certification->id,
                    'title' => "{$topic['title']}（{$certification->name}）",
                    'body' => $topic['body'],
                    'status' => $isResolved ? QaThreadStatus::Resolved->value : QaThreadStatus::Unresolved->value,
                    'resolved_at' => $isResolved ? $createdAt->copy()->addHours(5) : null,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);

                $replyCount = match ($i) {
                    0 => 0,
                    1 => 1,
                    2 => 2,
                    default => 3,
                };

                if ($replyCount > 0) {
                    $this->createReplies($thread, $otherStudents, $coaches, $createdAt, $replyCount);
                }
            }
        }

        // 4. 公開停止中（下書き・アーカイブ）の資格がある場合、管理者モデレーション確認用のスレッドを1件作成
        $unpublishedCert = Certification::query()
            ->where('status', '!=', CertificationStatus::Published->value)
            ->first();

        if ($unpublishedCert !== null) {
            $hiddenCreatedAt = now()->subDays(2);
            $hiddenThread = QaThread::query()->create([
                'user_id' => $fixedStudent->id,
                'certification_id' => $unpublishedCert->id,
                'title' => "【非公開資格】{$unpublishedCert->name}に関する質問",
                'body' => '公開停止中の資格に紐づくスレッドです。受講生・コーチには非表示、管理者画面でのみ閲覧・削除可能です。',
                'status' => QaThreadStatus::Unresolved->value,
                'resolved_at' => null,
                'created_at' => $hiddenCreatedAt,
                'updated_at' => $hiddenCreatedAt,
            ]);

            QaReply::query()->create([
                'qa_thread_id' => $hiddenThread->id,
                'user_id' => $fixedStudent->id,
                'body' => '非公開資格スレッドへのサンプル回答です。',
                'created_at' => $hiddenCreatedAt->copy()->addHour(),
                'updated_at' => $hiddenCreatedAt->copy()->addHour(),
            ]);
        }
    }

    /**
     * @param Collection<int, User> $students
     * @param Collection<int, User> $coaches
     */
    private function createReplies(
        QaThread $thread,
        Collection $students,
        Collection $coaches,
        Carbon $baseTime,
        int $count,
    ): void {
        $messages = [
            "ご質問ありがとうございます！\nまずは問題文の条件を箇条書きにして整理すると解きやすくなります。テキストの該当ページの図表もあわせて確認してみてください。",
            '私も同じ単元で迷いましたが、過去問を3年分解いたら出題パターンの違いがはっきり見えるようになりました！応援しています。',
            '補足ですが、模擬試験の解説にも同様の考え方が載っているので、復習の際にぜひ参考にしてみてください。',
        ];

        for ($r = 0; $r < $count; $r++) {
            $responder = ($r === 0 && $coaches->isNotEmpty())
                ? $coaches[$r % $coaches->count()]
                : $students[$r % $students->count()];

            $repliedAt = $baseTime->copy()->addHours($r + 1);

            QaReply::query()->create([
                'qa_thread_id' => $thread->id,
                'user_id' => $responder->id,
                'body' => $messages[$r % count($messages)],
                'created_at' => $repliedAt,
                'updated_at' => $repliedAt,
            ]);
        }
    }
}
