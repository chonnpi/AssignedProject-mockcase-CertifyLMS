<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Notification\IndexRequest;
use App\UseCases\Notification\IndexAction;
use App\UseCases\Notification\MarkAllAsReadAction;
use App\UseCases\Notification\MarkAsReadAction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;

/**
 * 通知コントローラ。認証ユーザー自身のアプリ内通知の閲覧・既読化を扱う。
 *
 * - index: 通知一覧（全件 / 未読のみタブ切替 + ページネーション）と未読件数を表示
 * - show: 自己完結型通知の全文詳細を表示し、同時に既読化（Policy::view で本人確認）
 * - markAsRead: 個別通知を既読化し、action_url（未設定時は notifications.show）へ redirect（Policy::markAsRead で本人確認）
 * - markAllAsRead: 認証ユーザー宛の未読通知を一括既読化し、一覧へ redirect
 */
class NotificationController extends Controller
{
    public function index(IndexRequest $request, IndexAction $action): View
    {
        $tab = $request->validated('tab') ?? 'all';
        $result = $action($request->user(), $tab);

        return view('notifications.index', [
            'notifications' => $result['notifications'],
            'unreadCount' => $result['unreadCount'],
            'tab' => $tab,
        ]);
    }

    public function show(DatabaseNotification $notification): View
    {
        $this->authorize('view', $notification);

        $notification->markAsRead();

        return view('notifications.show', [
            'notification' => $notification,
        ]);
    }

    public function markAsRead(DatabaseNotification $notification, MarkAsReadAction $action): RedirectResponse
    {
        $this->authorize('markAsRead', $notification);

        $redirectUrl = $action($notification);

        return redirect()->to($redirectUrl);
    }

    public function markAllAsRead(MarkAllAsReadAction $action): RedirectResponse
    {
        $action(request()->user());

        return redirect()
            ->route('notifications.index')
            ->with('success', 'すべての通知を既読にしました。');
    }
}
