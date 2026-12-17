<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class EventPolicy
{
    use HandlesAuthorization;

    /**
     * Gestión operativa de la Arena / motor de torneos (batallas, rondas, top, drop/add, finalizar).
     * Si el torneo está en estado final (COMPLETED, CLOSED, INVALID), solo admin puede editarlo.
     */
    public function manageArena(User $user, Event $event): bool
    {
        if ($event->isLocked()) {
            return $user->hasRole('admin');
        }

        if ($user->hasAnyRole(['admin', 'juez', 'arbitro', 'revisor'])) {
            return true;
        }

        $isAssignedJudge = $event->relationLoaded('judges')
            ? $event->judges->contains('id', $user->id)
            : $event->judges()->where('user_id', $user->id)->exists();

        if ($isAssignedJudge) {
            return true;
        }

        if (!$event->isTeamEvent() && (int) $event->created_by === (int) $user->id) {
            return true;
        }

        return false;
    }

    /**
     * Desbloquear una mesa/partida en curso.
     */
    public function unlockMatch(User $user, Event $event, ?int $lockedBy = null): bool
    {
        if ($event->isLocked()) {
            return $user->hasRole('admin');
        }

        if ($lockedBy !== null && $lockedBy === (int) $user->id) {
            return true;
        }

        return $user->hasAnyRole(['admin', 'juez', 'arbitro', 'revisor']);
    }

    /**
     * Iniciar torneo (pasar a LIVE).
     * Si ya está cerrado/finalizado, solo admin podría reabrirlo.
     */
    public function startTournament(User $user, Event $event): bool
    {
        if ($event->isLocked()) {
            return $user->hasRole('admin');
        }

        return $this->manageArena($user, $event);
    }

    /**
     * Editar metadatos del evento (Web y Hub CRUD).
     */
    public function editEvent(User $user, Event $event): bool
    {
        if ($event->isLocked()) {
            return $user->hasRole('admin');
        }

        return $user->hasAnyRole(['admin', 'juez', 'arbitro', 'revisor'])
            || (int) $event->created_by === (int) $user->id;
    }

    /**
     * Eliminar un evento (Web y Hub CRUD).
     */
    public function deleteEvent(User $user, Event $event): bool
    {
        if ($event->isLocked()) {
            return $user->hasRole('admin');
        }

        return $user->hasAnyRole(['admin', 'juez']);
    }

    /**
     * Añadir o quitar ayudantes locales del evento.
     */
    public function manageStaff(User $user, Event $event): bool
    {
        if ($event->isLocked()) {
            return $user->hasRole('admin');
        }

        return $user->hasAnyRole(['admin', 'juez'])
            || (!$event->isTeamEvent() && (int) $event->created_by === (int) $user->id);
    }

    /**
     * Auto-apuntarse o salirse como Staff oficial del torneo.
     */
    public function toggleSelfStaff(User $user, Event $event): bool
    {
        if ($event->isLocked()) {
            return $user->hasRole('admin');
        }

        return $user->hasAnyRole(['admin', 'juez', 'revisor']);
    }

    /**
     * Guardar/editar el deck de un jugador (propio o de terceros).
     * - Si el torneo está en estado final (COMPLETED, CLOSED, INVALID): solo admin.
     * - Propio deck: permitido si el evento está OPEN, o si el usuario puede gestionar la arena.
     * - Deck de otro jugador: solo si puede gestionar la arena.
     */
    public function editDeck(User $user, Event $event, int $targetUserId): bool
    {
        if ($event->isLocked()) {
            return $user->hasRole('admin');
        }

        if ($targetUserId === (int) $user->id) {
            return strtoupper((string) $event->status) === 'OPEN'
                || $this->manageArena($user, $event);
        }

        return $this->manageArena($user, $event);
    }

    /**
     * Guardar puestos finales / enlaces de cuadro desde la web.
     */
    public function updatePuestos(User $user, Event $event): bool
    {
        if ($event->isLocked()) {
            return $user->hasRole('admin');
        }

        return $this->manageArena($user, $event);
    }

    /**
     * Cambiar estado del evento desde la web (estadoTorneo / actualizarStatus).
     */
    public function changeStatus(User $user, Event $event): bool
    {
        if ($event->isLocked()) {
            return $user->hasRole('admin');
        }

        return $this->manageArena($user, $event);
    }

    /**
     * Validar torneo oficial y repartir puntuaciones de ranking (pasa a CLOSED).
     */
    public function validateScores(User $user, Event $event): bool
    {
        if ($event->isLocked()) {
            return $user->hasRole('admin');
        }

        return $user->hasAnyRole(['admin', 'juez']);
    }
}
