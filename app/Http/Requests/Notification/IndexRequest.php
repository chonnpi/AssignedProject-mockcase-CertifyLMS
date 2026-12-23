<?php

declare(strict_types=1);

namespace App\Http\Requests\Notification;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * 通知一覧アクセスの入力検証。認証済みユーザー（受講生 / コーチ等）のタブ切替（all / unread）とページ指定を検証する。
 */
final class IndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tab' => ['nullable', 'string', Rule::in(['all', 'unread'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
