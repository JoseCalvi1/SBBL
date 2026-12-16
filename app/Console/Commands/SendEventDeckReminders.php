<?php

namespace App\Console\Commands;

use App\Http\Controllers\PushNotificationController;
use App\Models\Event;
use App\Models\PushSubscription;
use App\Models\TournamentResult;
use App\Services\Push\WebPushService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SendEventDeckReminders extends Command
{
    protected $signature = 'events:deck-reminders';

    protected $description = 'Envía recordatorios Web Push (~1h antes) a inscritos en torneos que aún no han registrado su deck.';

    public function handle()
    {
        $publicKey = (string) config('sbbl.webpush.public_key');
        $privateKey = (string) config('sbbl.webpush.private_key');
        $subject = (string) config('sbbl.webpush.subject');

        if ($publicKey === '' || $privateKey === '') {
            $this->error('Claves VAPID no configuradas en .env (VAPID_PUBLIC_KEY / VAPID_PRIVATE_KEY).');
            return 1;
        }

        $now = Carbon::now();
        $windowStart = $now->copy();
        $windowEnd = $now->copy()->addMinutes(65);

        $events = Event::where('status', 'OPEN')
            ->whereDate('date', '>=', $now->copy()->subDay()->toDateString())
            ->whereDate('date', '<=', $now->copy()->addDay()->toDateString())
            ->get(['id', 'name', 'date', 'time', 'beys', 'status']);

        $matchingEvents = $events->filter(function (Event $event) use ($windowStart, $windowEnd) {
            $start = PushNotificationController::resolveEventStart($event);
            return $start && $start->between($windowStart, $windowEnd);
        });

        if ($matchingEvents->isEmpty()) {
            $this->info('Sin eventos próximos en la ventana de 1h.');
            return 0;
        }

        $webPush = new WebPushService($publicKey, $privateKey, $subject);

        $dominio = env('APP_DOMAIN', 'sbbl.es');
        $sentCount = 0;
        $expiredCount = 0;

        foreach ($matchingEvents as $event) {
            $eventStart = PushNotificationController::resolveEventStart($event);
            $minutesLeft = max(1, $now->diffInMinutes($eventStart, false));

            $pendingUserIds = DB::table('assist_user_event')
                ->where('event_id', $event->id)
                ->whereNull('deck_reminder_sent_at')
                ->pluck('user_id')
                ->all();

            if (empty($pendingUserIds)) {
                continue;
            }

            $usersWithDeck = TournamentResult::where('event_id', $event->id)
                ->whereIn('user_id', $pendingUserIds)
                ->distinct()
                ->pluck('user_id')
                ->all();

            $targetUserIds = array_values(array_diff($pendingUserIds, $usersWithDeck));
            if (empty($targetUserIds)) {
                continue;
            }

            $subscriptions = PushSubscription::whereIn('user_id', $targetUserIds)->get();
            if ($subscriptions->isEmpty()) {
                continue;
            }

            $payload = json_encode([
                'title' => '⏰ ¡Falta ' . ($minutesLeft >= 50 ? '1h' : $minutesLeft . ' min') . ' para ' . $event->name . '!',
                'body' => 'Aún no has registrado tu deck. Toca aquí para meterlo antes de que empiece el torneo.',
                'icon' => '/icons/icon-192x192.png',
                'badge' => '/icons/icon-192x192.png',
                'url' => 'https://hub.' . $dominio . '/?openDeck=' . $event->id,
                'tag' => 'deck-reminder-' . $event->id,
            ]);

            $notifiedUsers = [];
            foreach ($subscriptions as $sub) {
                $result = $webPush->send(
                    $sub->endpoint,
                    (string) $sub->public_key,
                    (string) $sub->auth_token,
                    $payload
                );

                if ($result['success']) {
                    $sentCount++;
                    $notifiedUsers[] = $sub->user_id;
                } elseif ($result['expired']) {
                    $sub->delete();
                    $expiredCount++;
                }
            }

            $notifiedUsers = array_values(array_unique($notifiedUsers));
            if (!empty($notifiedUsers)) {
                DB::table('assist_user_event')
                    ->where('event_id', $event->id)
                    ->whereIn('user_id', $notifiedUsers)
                    ->update(['deck_reminder_sent_at' => Carbon::now()]);
            }
        }

        $this->info("Recordatorios enviados: {$sentCount}. Suscripciones caducadas limpiadas: {$expiredCount}.");
        return 0;
    }
}
