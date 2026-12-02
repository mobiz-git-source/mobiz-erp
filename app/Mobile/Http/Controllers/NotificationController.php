<?php

namespace App\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;

use App\Mobile\Models\AppNotification;
use App\Mobile\Models\UserFcmToken;
use Illuminate\Http\Request;
use App\Mobile\Jobs\SendFcmNotification;
use App\Mobile\Models\UserDeviceToken;

class NotificationController extends Controller
{
    // CREATE notification + queue FCM job
    public function send(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'title'   => 'required|string',
            'body'    => 'nullable|string',
            'type'    => 'nullable|string',
            'data'    => 'nullable|array',
        ]);

        // Store to DB
        $notification = AppNotification::create([
            'user_id' => $validated['user_id'],
            'title'   => $validated['title'],
            'body'    => $validated['body'] ?? '',
            'type'    => $validated['type'] ?? 'general',
            'data'    => $validated['data'] ?? [],
            'is_read' => false
        ]);

        // Dispatch FCM push in background
        SendFcmNotification::dispatch($notification);

        return response()->json([
            'status' => true,
            'message' => 'Notification created & queued for sending.',
            'data' => $notification
        ]);
    }

    // Fetch list for Flutter app

    public function list($user_id)
    {
        try {
            // Validate user_id
            if (!is_numeric($user_id) || $user_id <= 0) {
                return response()->json([
                    'status' => false,
                    'message' => 'Invalid user ID'
                ], 400);
            }

            // Get notifications
            $notifications = AppNotification::where('user_id', $user_id)
                ->orderBy('created_at', 'DESC')
                ->limit(50)
                ->get();

          


            return response()->json([
                'status' => true,
                'notifications' => $notifications,
            ]);

        } catch (\Exception $e) {
            \Log::error('Notification error: ' . $e->getMessage());
            return response()->json([
                'status' => false,
                'message' => 'Server error: ' . $e->getMessage()
            ], 500);
        }
    }


public function markRead(Request $request)
{
    $request->validate([
        'notification_id' => 'nullable|integer'
    ]);

    $user_id = $request->user_id;

    // If notification_id is provided → mark that one
    if ($request->notification_id) {

        $notification = AppNotification::where('id', $request->notification_id)
            ->where('user_id', $user_id)
            ->first();

        if (!$notification) {
            return response()->json([
                'status' => false,
                'message' => 'Notification not found'
            ], 404);
        }

        $notification->update([
            'is_read' => 1,
            'read_at' => now()
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Notification marked as read'
        ]);
    }

    // Otherwise mark all notifications for this device
    AppNotification::where('user_id', $user_id)
        ->where('is_read', 0)
        ->update([
            'is_read' => 1,
            'read_at' => now()
        ]);

    return response()->json([
        'status' => true,
        'message' => 'All notifications marked as read'
    ]);
}


    // Mark all as read (optional additional endpoint)
    public function markAllRead(Request $request)
    {
        $user_id = $request->user()->id;

        AppNotification::where('user_id', $user_id)
            ->unread()
            ->update([
                'is_read' => true,
                'read_at' => now()
            ]);

        return response()->json([
            'status' => true,
            'message' => 'All notifications marked as read'
        ]);
    }

    public function updateFcmToken(Request $request)
{
    $request->validate([
        'user_id' => 'required|integer',
        'fcm_token' => 'required|string',
        'device_id' => 'nullable|string'
    ]);

    try {
        $result = UserDeviceToken::updateOrCreate(
            [
                'user_id' => $request->user_id,
                'device_id' => $request->device_id
            ],
            [
                'fcm_token' => $request->fcm_token
            ]
        );

        return response()->json([
            'status' => true,
            'message' => 'FCM token updated successfully',
            'data' => $result
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'status' => false,
            'message' => 'Error updating token: ' . $e->getMessage()
        ], 500);
    }
}

}