<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\QaThreadStatus;
use App\Enums\UserRole;
use Database\Factories\QaThreadFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 公開型 Q&A 掲示板の質問スレッドを表す Model。
 *
 * 関連: User(投稿者) / Certification(対象資格) / QaReply(回答一覧)
 * scope: visibleTo(User, bool) / filter(array)
 */
class QaThread extends Model
{
    /** @use HasFactory<QaThreadFactory> */
    use HasFactory, HasUlids;

    protected $fillable = [
        'user_id',
        'certification_id',
        'title',
        'body',
        'status',
        'resolved_at',
    ];

    protected $casts = [
        'status' => QaThreadStatus::class,
        'resolved_at' => 'datetime',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Certification, $this>
     */
    public function certification(): BelongsTo
    {
        return $this->belongsTo(Certification::class);
    }

    /**
     * @return HasMany<QaReply, $this>
     */
    public function replies(): HasMany
    {
        return $this->hasMany(QaReply::class)->orderBy('created_at');
    }

    /**
     * 閲覧者（受講生 / コーチ / 管理者）の権限に応じた閲覧可能スレッドに絞り込む scope。
     * 管理者は公開停止中の資格を含むすべてのスレッドを閲覧可能なため、絞り込みを行わない。
     * 一般画面では公開判定を Certification::published() に委譲し、
     * コーチの場合は User::coachingCertificationIds() で担当資格 ID 配列を取得して絞り込む。
     */
    public function scopeVisibleTo(Builder $query, User $viewer, bool $isAdminContext = false): Builder
    {
        if ($isAdminContext) {
            return $query;
        }

        $query->whereHas('certification', fn (Builder $q) => $q->published());

        if ($viewer->role === UserRole::Coach) {
            $query->whereIn('certification_id', $viewer->coachingCertificationIds());
        }

        return $query;
    }

    /**
     * 一覧画面の検索条件（status / certification_id / keyword）を適用する scope。
     *
     * @param array{status?: ?string, certification_id?: ?string, keyword?: ?string} $filters
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        if (($filters['status'] ?? '') !== '') {
            $query->where('status', $filters['status']);
        }

        if (($filters['certification_id'] ?? '') !== '') {
            $query->where('certification_id', $filters['certification_id']);
        }

        if (($filters['keyword'] ?? '') !== '') {
            $keyword = $filters['keyword'];
            $query->where(function (Builder $q) use ($keyword): void {
                $q->where('title', 'LIKE', '%'.$keyword.'%')
                    ->orWhere('body', 'LIKE', '%'.$keyword.'%');
            });
        }

        return $query;
    }
}
