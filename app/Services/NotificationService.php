<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;

class NotificationService
{
    /**
     * Create a new notification
     */
    public static function create($data)
    {
        return Notification::create([
            'user_id' => $data['user_id'],
            'type' => $data['type'],
            'title' => $data['title'],
            'message' => $data['message'],
            'data' => $data['data'] ?? null,
            'related_id' => $data['related_id'] ?? null,
            'related_type' => $data['related_type'] ?? null,
            'store_id' => $data['store_id'] ?? auth()->user()->store_id,
        ]);
    }

    /**
     * Send job assignment notification
     */
    public static function sendJobAssignmentNotification($job, $assignedTo = null)
    {
        if (!$assignedTo && $job->assigned_to) {
            $assignedTo = $job->assigned_to;
        }

        if (!$assignedTo) {
            return null;
        }

        // Get user info
        $assignedUser = User::find($assignedTo);
        $assignedByName = auth()->user()->name;
        $assignedToName = $assignedUser ? $assignedUser->name : 'User';

        return self::create([
            'user_id' => $assignedTo,
            'type' => 'job_assigned',
            'title' => 'Job Assignment',
            'message' => "Job #{$job->job_number} has been assigned to {$assignedToName} by {$assignedByName}",
            'data' => [
                'job_id' => $job->id,
                'job_number' => $job->job_number,
                'customer' => $job->customer->name ?? 'N/A',
                'assigned_by' => $assignedByName,
                'assigned_to' => $assignedToName,
                'assigned_to_id' => $assignedTo,
                'start_date' => $job->start_date,
                'end_date' => $job->end_date,
            ],
            'related_id' => $job->id,
            'related_type' => 'Job',
            'store_id' => $job->store_id,
        ]);
    }

    /**
     * Send job update notification
     */
    public static function sendJobUpdateNotification($job, $changes, $assignedTo = null)
    {
        if (!$assignedTo && $job->assigned_to) {
            $assignedTo = $job->assigned_to;
        }

        if (!$assignedTo) {
            return null;
        }

        // Get user info
        $assignedUser = User::find($assignedTo);
        $updatedByName = auth()->user()->name;
        $assignedToName = $assignedUser ? $assignedUser->name : 'User';

        $changeMessages = [];
        foreach ($changes as $field => $values) {
            $changeMessages[] = "{$field}: {$values['from']} → {$values['to']}";
        }

        return self::create([
            'user_id' => $assignedTo,
            'type' => 'job_updated',
            'title' => 'Job Update Notification',
            'message' => "Job #{$job->job_number} has been updated by {$updatedByName} and is assigned to {$assignedToName}",
            'data' => [
                'job_id' => $job->id,
                'job_number' => $job->job_number,
                'changes' => $changes,
                'updated_by' => $updatedByName,
                'assigned_to' => $assignedToName,
                'assigned_to_id' => $assignedTo,
                'change_summary' => implode(', ', $changeMessages),
            ],
            'related_id' => $job->id,
            'related_type' => 'Job',
            'store_id' => $job->store_id,
        ]);
    }

    /**
     * Send activity assignment notification
     */
    public static function sendActivityAssignmentNotification($activity, $assignedTo = null)
    {
        if (!$assignedTo && $activity->assigned_to) {
            $assignedTo = $activity->assigned_to;
        }

        if (!$assignedTo) {
            return null;
        }

        // Get user info
        $assignedUser = User::find($assignedTo);
        $assignedByName = auth()->user()->name;
        $assignedToName = $assignedUser ? $assignedUser->name : 'User';
        
        // Get job number with null check - fix for the error
        $jobNumber = $activity->job->job_number ?? 'N/A';

        return self::create([
            'user_id' => $assignedTo,
            'type' => 'activity_assigned',
            'title' => 'Activity Assignment',
            'message' => "Activity '{$activity->product->name}' has been assigned to {$assignedToName} by {$assignedByName} for Job #{$jobNumber}",
            'data' => [
                'activity_id' => $activity->id,
                'job_id' => $activity->job_id,
                'job_number' => $jobNumber,
                'activity_name' => $activity->product->name,
                'assigned_by' => $assignedByName,
                'assigned_to' => $assignedToName,
                'assigned_to_id' => $assignedTo,
                'department' => $activity->department->name ?? 'N/A',
                'status' => $activity->status,
            ],
            'related_id' => $activity->id,
            'related_type' => 'JobActivity',
            'store_id' => $activity->store_id,
        ]);
    }

    /**
     * Get unread notifications count for user
     */
    public static function getUnreadCount($userId)
    {
        return Notification::where('user_id', $userId)
            ->where('is_read', false)
            ->count();
    }

    /**
     * Get notifications for user
     */
    public static function getUserNotifications($userId, $limit = 20)
    {
        return Notification::where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Send job completion notification (Optional - if you need this)
     */
    public static function sendJobCompletionNotification($job, $completedBy = null)
    {
        $completedByName = $completedBy ? User::find($completedBy)->name : auth()->user()->name;
        
        return self::create([
            'user_id' => $job->assigned_to,
            'type' => 'job_completed',
            'title' => 'Job Completed',
            'message' => "Job #{$job->job_number} has been completed by {$completedByName}",
            'data' => [
                'job_id' => $job->id,
                'job_number' => $job->job_number,
                'completed_by' => $completedByName,
                'completed_at' => now(),
                'customer' => $job->customer->name ?? 'N/A',
            ],
            'related_id' => $job->id,
            'related_type' => 'Job',
            'store_id' => $job->store_id,
        ]);
    }

    /**
     * Send general notification to specific user
     */
    public static function sendUserNotification($userId, $title, $message, $data = [], $relatedId = null, $relatedType = null)
    {
        $user = User::find($userId);
        if (!$user) {
            return null;
        }

        $senderName = auth()->user()->name;
        $recipientName = $user->name;

        return self::create([
            'user_id' => $userId,
            'type' => 'general',
            'title' => $title,
            'message' => "{$message} (Sent by {$senderName} to {$recipientName})",
            'data' => array_merge($data, [
                'sender' => $senderName,
                'recipient' => $recipientName,
                'sent_at' => now(),
            ]),
            'related_id' => $relatedId,
            'related_type' => $relatedType,
            'store_id' => $user->store_id,
        ]);
    }
}