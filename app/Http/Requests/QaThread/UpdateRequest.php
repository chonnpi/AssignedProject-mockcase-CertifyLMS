<?php

declare(strict_types=1);

namespace App\Http\Requests\QaThread;

use App\Models\QaThread;
use Illuminate\Foundation\Http\FormRequest;

/**
 * 質問掲示板のスレッド編集リクエスト。
 *
 * タイトル（200文字以内）と本文（5000文字以内）のみ更新可能とし、対象資格（certification_id）の変更は受け付けない。
 */
class UpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var QaThread|null $thread */
        $thread = $this->route('thread');

        return $thread !== null && ($this->user()?->can('update', $thread) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'タイトル',
            'body' => '本文',
        ];
    }
}
