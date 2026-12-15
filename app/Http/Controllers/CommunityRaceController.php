<?php

namespace App\Http\Controllers;

use App\Models\CommunityRaceSquad;
use App\Models\CommunityRaceSquadMember;
use App\Models\CommunityRaceSquadMessage;
use App\Services\CommunityRace\CommunityRaceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CommunityRaceController extends Controller
{
    private CommunityRaceService $service;

    public function __construct(CommunityRaceService $service)
    {
        $this->service = $service;
    }

    /**
     * Página web pública/autenticada de Community Race (/community-race).
     */
    public function index(Request $request)
    {
        $userId = Auth::id();
        $cycleCode = $request->query('cycle');
        $raceData = $this->service->getDashboardPayload($userId, $cycleCode ? (string) $cycleCode : null);

        return view('community_race.index', compact('raceData'));
    }

    /**
     * Endpoint JSON compartido para el Hub PWA y la Web.
     */
    public function apiDashboard(Request $request)
    {
        $cycleCode = $request->query('cycle');
        $payload = $this->service->getDashboardPayload(Auth::id(), $cycleCode ? (string) $cycleCode : null);

        return response()->json($payload);
    }

    /**
     * Mensajes del chat privado de un escuadrón.
     */
    public function getSquadMessages(int $squadId)
    {
        $user = Auth::user();
        if (!$user || !$this->canAccessSquadChat($squadId, $user)) {
            return response()->json(['error' => 'No perteneces a este escuadrón.'], 403);
        }

        $messages = CommunityRaceSquadMessage::with(['user.profile.province', 'user.profile.region'])
            ->where('squad_id', $squadId)
            ->orderByDesc('id')
            ->limit(60)
            ->get()
            ->reverse()
            ->values()
            ->map(fn ($msg) => $this->formatMessage($msg));

        return response()->json(['messages' => $messages]);
    }

    /**
     * Publicar un mensaje en el chat privado de un escuadrón.
     */
    public function storeSquadMessage(Request $request, int $squadId)
    {
        $user = Auth::user();
        if (!$user || !$this->canAccessSquadChat($squadId, $user)) {
            return response()->json(['error' => 'No perteneces a este escuadrón.'], 403);
        }

        $squad = CommunityRaceSquad::with('cycle')->findOrFail($squadId);
        if ($squad->cycle && $squad->cycle->status === 'closed') {
            return response()->json(['error' => 'Este ciclo ya está cerrado (chat en solo lectura).'], 422);
        }

        $data = $request->validate([
            'message' => 'required|string|min:1|max:500',
        ]);

        $cleanMessage = trim($data['message']);
        if ($cleanMessage === '') {
            return response()->json(['error' => 'El mensaje no puede estar vacío.'], 422);
        }

        $msg = CommunityRaceSquadMessage::create([
            'squad_id' => $squadId,
            'user_id' => $user->id,
            'is_system' => false,
            'message' => $cleanMessage,
        ]);

        $msg->load(['user.profile.province', 'user.profile.region']);

        return response()->json([
            'success' => true,
            'message' => $this->formatMessage($msg),
        ]);
    }

    private function canAccessSquadChat(int $squadId, $user): bool
    {
        if (method_exists($user, 'hasRole') && $user->hasRole('admin')) {
            return true;
        }

        return CommunityRaceSquadMember::where('squad_id', $squadId)
            ->where('user_id', $user->id)
            ->exists();
    }

    private function formatMessage(CommunityRaceSquadMessage $msg): array
    {
        $profile = ($msg->user && $msg->user->profile) ? $msg->user->profile : null;
        $location = null;
        if ($profile) {
            $location = $profile->province ? $profile->province->name : ($profile->region ? $profile->region->name : null);
        }

        return [
            'id' => $msg->id,
            'squad_id' => $msg->squad_id,
            'user_id' => $msg->user_id,
            'is_system' => (bool) $msg->is_system,
            'user_name' => $msg->is_system ? 'SISTEMA SBBL' : ($msg->user ? $msg->user->name : 'Blader'),
            'avatar_url' => $msg->is_system
                ? null
                : ($profile ? $profile->avatar_url : asset('storage/upload-profiles/Base/DranDagger.webp')),
            'location' => $location,
            'message' => $msg->message,
            'time' => $msg->created_at ? $msg->created_at->format('d/m H:i') : '',
            'is_mine' => !$msg->is_system && Auth::id() && (int) $msg->user_id === (int) Auth::id(),
        ];
    }
}
