<?php

declare(strict_types=1);

namespace App\Exceptions\Plan;

use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Throwable;

/**
 * 受講プランの状態遷移制約（draft → published → archived → draft）や
 * 削除制限（下書き以外・受講者または履歴が紐づくプランの削除禁止）に違反した際に throw される例外（HTTP 409）。
 */
final class PlanInvalidTransitionException extends ConflictHttpException
{
    public static function forPublish(): self
    {
        return new self('下書き状態のプランのみ公開できます。');
    }

    public static function forArchive(): self
    {
        return new self('公開中のプランのみアーカイブできます。');
    }

    public static function forUnarchive(): self
    {
        return new self('アーカイブ済みのプランのみ下書きへ戻せます。');
    }

    public static function forDeleteRestricted(): self
    {
        return new self('下書き状態かつ受講者・履歴が紐づいていないプランのみ削除できます。');
    }

    private function __construct(string $message, ?Throwable $previous = null)
    {
        parent::__construct($message, $previous);
    }
}
