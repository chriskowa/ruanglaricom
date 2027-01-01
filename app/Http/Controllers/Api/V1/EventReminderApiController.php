<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Event;
use App\Models\EventReminder;
use App\Models\User;
use App\Services\EventReminderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EventReminderApiController extends BaseApiController
{
    public function show(Request $request, string $slug): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $event = Event::where('slug', $slug)->first();

        if (! $event) {
            return $this->errorResponse('Event tidak ditemukan.', 404);
        }

        $reminder = EventReminder::where('user_id', $user->id)
            ->where('event_id', $event->id)
            ->first();

        return $this->successResponse([
            'active' => (bool) $reminder,
            'notify_email' => $reminder ? (bool) $reminder->notify_email : true,
            'notify_push' => $reminder ? (bool) $reminder->notify_push : true,
        ], 'Status pengingat event');
    }

    public function toggle(Request $request, string $slug, EventReminderService $service): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $event = Event::where('slug', $slug)->first();

        if (! $event) {
            return $this->errorResponse('Event tidak ditemukan.', 404);
        }

        $result = $service->toggle(
            user: $user,
            event: $event,
            notifyEmail: $request->boolean('notify_email', true),
            notifyPush: $request->boolean('notify_push', true),
            updateOnly: $request->boolean('update_only', false),
        );

        return $this->successResponse($result, $result['message']);
    }
}
