<?php

namespace App\Mobile\Jobs;

use App\Mobile\Models\AppNotification;
use App\Mobile\Services\AppPush;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

/**
 * Sends one saved app notification to the user's devices.
 * (2026-11-23) now through App\Mobile\Services\AppPush: it used a UserFcmToken model that does not exist (the app saves
 * its tokens in user_device_tokens) and a placeholder Firebase project id, so no push was ever delivered.
 */
class SendFcmNotification implements ShouldQueue
{
    use Dispatchable, Queueable;

    public $notification;

    public function __construct(AppNotification $notification)
    {
        $this->notification = $notification;
    }

    public function handle()
    {
        $n = $this->notification;
        AppPush::send((int) $n->user_id, (string) $n->title, (string) ($n->body ?? ''), array_merge(
            (array) ($n->data ?? []),
            ['notification_id' => (string) $n->id, 'type' => (string) ($n->type ?? 'general'), 'click_action' => 'FLUTTER_NOTIFICATION_CLICK']
        ));
        $n->update(['sent_at' => now()]);
    }
}
