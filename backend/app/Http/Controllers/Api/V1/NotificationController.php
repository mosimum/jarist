<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\UserNotification;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = UserNotification::where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->paginate(30);

        return ApiResponse::paginated($notifications, fn (UserNotification $notification) => [
            'id' => $notification->id,
            'type' => $notification->type,
            'title' => $notification->title,
            'body' => $notification->body,
            'action_url' => $notification->action_url,
            'read_at' => $notification->read_at,
            'created_at' => $notification->created_at,
        ]);
    }

    public function unreadCount(Request $request)
    {
        return ApiResponse::ok([
            'count' => UserNotification::where('user_id', $request->user()->id)->whereNull('read_at')->count(),
        ]);
    }

    public function markRead(Request $request, UserNotification $notification)
    {
        if ($notification->user_id !== $request->user()->id) {
            return ApiResponse::error('اعلان پیدا نشد.', 'not_found', 404);
        }

        $notification->update(['read_at' => now()]);

        return ApiResponse::ok(['read' => true]);
    }

    public function markAllRead(Request $request)
    {
        UserNotification::where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);

        return ApiResponse::ok(['read' => true]);
    }
}
