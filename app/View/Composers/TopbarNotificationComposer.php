<?php

namespace App\View\Composers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class TopbarNotificationComposer
{
    public function compose(View $view): void
    {
        $notifications = collect();
        $unreadCount = 0;

        $user = Auth::user();
        if ($user && Schema::hasTable('notifications')) {
            $notifications = $user->notifications()
                ->latest()
                ->limit(10)
                ->get();

            $unreadCount = $user->unreadNotifications()->count();
        }

        $view->with('topbarNotifications', $notifications);
        $view->with('unreadNotificationCount', $unreadCount);
    }
}
