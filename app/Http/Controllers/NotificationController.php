<?php

namespace App\Http\Controllers;

use App\Actions\Notification\MarkNotificationRead;
use App\Models\Complaint;
use App\Models\Kost;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    /**
     * Show the signed-in user's notifications, newest first.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        $notifications = $user->notifications()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->through(fn (Notification $notification): array => $this->toArray($notification));

        return Inertia::render('notifications/index', [
            'notifications' => $notifications,
            'unread_count' => $user->notifications()->whereNull('read_at')->count(),
        ]);
    }

    /**
     * Return the unread count and the five newest unread notifications.
     */
    public function unread(Request $request): JsonResponse
    {
        $user = $request->user();

        $latest = $user->notifications()
            ->whereNull('read_at')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(fn (Notification $notification): array => $this->toArray($notification))
            ->values();

        return response()->json([
            'count' => $user->notifications()->whereNull('read_at')->count(),
            'latest' => $latest,
        ]);
    }

    /**
     * Mark one notification as read and send the user to its reference.
     */
    public function read(Request $request, MarkNotificationRead $action): RedirectResponse
    {
        $notification = $action->handle(
            $request->user(),
            $request->string('notification')->toString(),
        );

        if ($notification->reference_type === 'kost' && $notification->reference_id !== null) {
            $user = $request->user();

            if ($user?->isAdmin()) {
                $kost = Kost::query()->find($notification->reference_id);

                return $kost instanceof Kost
                    ? to_route('admin.kosts.show', $kost)
                    : to_route('admin.kosts.index');
            }

            return to_route('owner.kosts.index');
        }

        if ($notification->reference_type === 'complaint' && $notification->reference_id !== null) {
            $complaint = $request->user()?->complaints()->find($notification->reference_id);

            if ($complaint instanceof Complaint) {
                return to_route('complaints.show', $complaint);
            }
        }

        return to_route('notifications.index');
    }

    /**
     * Mark every unread notification of the signed-in user as read.
     */
    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->notifications()
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return to_route('notifications.index');
    }

    /**
     * @return array{id: string, type: string, message: string, reference_type: string|null, read_at: string|null, created_at: string|null}
     */
    private function toArray(Notification $notification): array
    {
        return [
            'id' => $notification->id,
            'type' => $notification->type,
            'message' => $notification->message,
            'reference_type' => $notification->reference_type,
            'read_at' => $notification->read_at?->toIso8601String(),
            'created_at' => $notification->created_at?->toIso8601String(),
        ];
    }
}
