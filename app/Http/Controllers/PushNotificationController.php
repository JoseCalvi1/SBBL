<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\PushSubscription;
use App\Models\TournamentResult;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PushNotificationController extends Controller
{
    public function subscribe(Request $request)
    {
        $data = $request->validate([
            'endpoint' => 'required|url|max:2000',
            'keys.p256dh' => 'required|string|max:255',
            'keys.auth' => 'required|string|max:255',
            'contentEncoding' => 'nullable|string|max:32',
        ]);

        $endpoint = $data['endpoint'];
        $endpointHash = hash('sha256', $endpoint);

        PushSubscription::updateOrCreate(
            ['endpoint_hash' => $endpointHash],
            [
                'user_id' => Auth::id(),
                'endpoint' => $endpoint,
                'public_key' => $data['keys']['p256dh'],
                'auth_token' => $data['keys']['auth'],
                'content_encoding' => $data['contentEncoding'] ?? 'aes128gcm',
            ]
        );

        return response()->json([
            'success' => true,
            'message' => '🔔 Avisos de torneos activados en este dispositivo.',
        ]);
    }

    public function unsubscribe(Request $request)
    {
        $data = $request->validate([
            'endpoint' => 'nullable|string|max:2000',
            'all' => 'nullable|boolean',
        ]);

        $userId = Auth::id();

        if (!empty($data['all'])) {
            PushSubscription::where('user_id', $userId)->delete();
        } elseif (!empty($data['endpoint'])) {
            PushSubscription::where('user_id', $userId)
                ->where('endpoint_hash', hash('sha256', $data['endpoint']))
                ->delete();
        }

        return response()->json([
            'success' => true,
            'message' => '🔕 Avisos de torneos desactivados.',
        ]);
    }

    /**
     * Devuelve los eventos próximos (<= 60 min) donde el usuario está inscrito pero aún no ha metido su deck.
     */
    public function pendingDeckReminders()
    {
        $userId = Auth::id();
        $now = Carbon::now();
        $windowStart = $now->copy()->subMinutes(15);
        $windowEnd = $now->copy()->addMinutes(60);

        $events = Event::where('status', 'OPEN')
            ->whereHas('users', function ($q) use ($userId) {
                $q->where('users.id', $userId);
            })
            ->whereDate('date', '>=', $now->copy()->subDay()->toDateString())
            ->whereDate('date', '<=', $now->copy()->addDay()->toDateString())
            ->get(['id', 'name', 'date', 'time', 'beys', 'status']);

        if ($events->isEmpty()) {
            return response()->json(['reminders' => []]);
        }

        $eventIdsWithDeck = TournamentResult::where('user_id', $userId)
            ->whereIn('event_id', $events->pluck('id'))
            ->distinct()
            ->pluck('event_id')
            ->all();

        $reminders = [];

        foreach ($events as $event) {
            if (in_array($event->id, $eventIdsWithDeck)) {
                continue;
            }

            $eventStart = self::resolveEventStart($event);
            if (!$eventStart) {
                continue;
            }

            if ($eventStart->between($windowStart, $windowEnd)) {
                $minutesLeft = max(0, $now->diffInMinutes($eventStart, false));
                $reminders[] = [
                    'event_id' => $event->id,
                    'name' => $event->name,
                    'time' => $eventStart->format('H:i'),
                    'minutes_left' => $minutesLeft,
                    'beys' => $event->beys,
                ];
            }
        }

        return response()->json(['reminders' => $reminders]);
    }

    public static function resolveEventStart(Event $event): ?Carbon
    {
        if (empty($event->date)) {
            return null;
        }

        $dateStr = Carbon::parse($event->date)->format('Y-m-d');
        $timeStr = trim((string) ($event->time ?? ''));

        if ($timeStr === '') {
            return null;
        }

        // Normalizar formatos tipo "10:00", "10:00:00", "10:00h"
        $timeStr = preg_replace('/[^0-9:]/', '', $timeStr);
        if (preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', $timeStr)) {
            return Carbon::parse($dateStr . ' ' . $timeStr);
        }

        return null;
    }
}
