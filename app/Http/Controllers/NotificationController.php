<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = $request->user()
            ->notifications()
            ->latest()
            ->get();

        // 通知一覧画面に渡す
        return view('notifications.index', compact('notifications'));
    }

    public function read($id)
{
    $notification = auth()->user()
        ->notifications()
        ->where('id', $id)
        ->firstOrFail();

    $notification->markAsRead();

    return redirect()
        ->route('notifications.index')
        ->with('success', '通知を既読にしました。');
}
}
