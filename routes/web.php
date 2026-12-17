<?php

use App\Http\Controllers\CommunityRaceController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\HubController;
use App\Http\Controllers\PushNotificationController;
use App\Http\Controllers\Rpg\RpgAdminController;
use App\Http\Controllers\Rpg\RpgController;
use App\Http\Controllers\Rpg\RpgProfileController;
use App\Http\Controllers\TournamentEngineController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

$dominio = env('APP_DOMAIN', 'sbbl.es');

/*
|--------------------------------------------------------------------------
| 1. CRON Y UTILIDADES DE SISTEMA
|--------------------------------------------------------------------------
*/
Route::get('/cron/ejecutar-turno/conquista-modo-manual-SBBLS2', function (\Illuminate\Http\Request $request) {
    $expectedToken = (string) config('sbbl.cron_token');
    $providedToken = (string) ($request->header('X-Cron-Token') ?: $request->query('token', ''));

    if ($expectedToken === '' || !hash_equals($expectedToken, $providedToken)) {
        abort(403, 'Acceso no autorizado.');
    }

    @set_time_limit(120);
    try {
        Artisan::call('game:resolve');
        return '✅ TURNO EJECUTADO CORRECTAMENTE. Log: <br><pre>' . Artisan::output() . '</pre>';
    } catch (\Throwable $e) {
        return '❌ ERROR: ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')';
    }
});

Route::get('/limpiar-cache', function (\Illuminate\Http\Request $request) {
    $expectedToken = (string) config('sbbl.cron_token');
    $providedToken = (string) ($request->header('X-Cron-Token') ?: $request->query('token', ''));

    if ($expectedToken === '' || !hash_equals($expectedToken, $providedToken)) {
        abort(403, 'Acceso no autorizado.');
    }

    Artisan::call('cache:clear');
    return '¡Caché borrada correctamente!';
});

Route::get('/cron/fantasy-weekly', function (\Illuminate\Http\Request $request) {
    $expectedToken = (string) config('sbbl.cron_token');
    $providedToken = (string) ($request->header('X-Cron-Token') ?: $request->query('token', ''));

    if ($expectedToken === '' || !hash_equals($expectedToken, $providedToken)) {
        abort(403, 'Acceso no autorizado.');
    }

    Artisan::call('fantasy:weekly-rewards');
    return '<pre>' . Artisan::output() . '</pre>';
});

Route::get('/cron/fantasy-monthly', function (\Illuminate\Http\Request $request) {
    $expectedToken = (string) config('sbbl.cron_token');
    $providedToken = (string) ($request->header('X-Cron-Token') ?: $request->query('token', ''));

    if ($expectedToken === '' || !hash_equals($expectedToken, $providedToken)) {
        abort(403, 'Acceso no autorizado.');
    }

    Artisan::call('fantasy:monthly-rewards');
    return '<pre>' . Artisan::output() . '</pre>';
});

Route::get('/cron/community-race-draft', function (\Illuminate\Http\Request $request) {
    $expectedToken = (string) config('sbbl.cron_token');
    $providedToken = (string) ($request->header('X-Cron-Token') ?: $request->query('token', ''));

    if ($expectedToken === '' || !hash_equals($expectedToken, $providedToken)) {
        abort(403, 'Acceso no autorizado.');
    }

    Artisan::call('community-race:draft');
    return '<pre>' . Artisan::output() . '</pre>';
});

Route::get('/cron/community-race-close', function (\Illuminate\Http\Request $request) {
    $expectedToken = (string) config('sbbl.cron_token');
    $providedToken = (string) ($request->header('X-Cron-Token') ?: $request->query('token', ''));

    if ($expectedToken === '' || !hash_equals($expectedToken, $providedToken)) {
        abort(403, 'Acceso no autorizado.');
    }

    Artisan::call('community-race:close-month');
    return '<pre>' . Artisan::output() . '</pre>';
});

Route::get('/cron/event-deck-reminders', function (\Illuminate\Http\Request $request) {
    $expectedToken = (string) config('sbbl.cron_token');
    $providedToken = (string) ($request->header('X-Cron-Token') ?: $request->query('token', ''));

    if ($expectedToken === '' || !hash_equals($expectedToken, $providedToken)) {
        abort(403, 'Acceso no autorizado.');
    }

    Artisan::call('events:deck-reminders');
    return '<pre>' . Artisan::output() . '</pre>';
});

/*
|--------------------------------------------------------------------------
| 2. API Y MOTOR DE TORNEOS COMPARTIDO (Accesible desde Web y Hub)
|--------------------------------------------------------------------------
*/
// Visor público del Cuadro Eliminatorio y Clasificación en directo
Route::get('/torneos/{eventId}/cuadro', [TournamentEngineController::class, 'showBracket'])->name('torneo.bracket');
Route::get('/api/torneos/{eventId}/clasificacion', [TournamentEngineController::class, 'getStandings']);
Route::get('/api/torneos/{eventId}/cuadro/html', [TournamentEngineController::class, 'renderBracketHtml']);
Route::get('/torneos/{eventId}/tv', [TournamentEngineController::class, 'showStadiumTv'])->name('torneo.tv');
Route::get('/torneos/{eventId}/camara', [TournamentEngineController::class, 'showCameraMode'])->name('torneo.camera');
Route::get('/api/torneos/{eventId}/camara/estado', [TournamentEngineController::class, 'getCameraState']);

// Endpoints protegidos compartidos entre el Hub y la Web Principal
Route::middleware('auth')->prefix('api')->group(function () {
    // Datos generales del Hub y Decks
    Route::get('/torneos', [HubController::class, 'getTorneos']);
    Route::get('/piezas', [HubController::class, 'getPiezas']);
    Route::get('/regiones', [HubController::class, 'getRegiones']);
    Route::get('/meta', [HubController::class, 'getMeta']);
    Route::get('/ultimo-deck', [HubController::class, 'getUltimoDeck']);
    Route::get('/ranking', [HubController::class, 'getRanking']);
    Route::get('/ranking-equipos', [HubController::class, 'getTeamRanking']);
    Route::get('/community-race', [CommunityRaceController::class, 'apiDashboard']);
    Route::get('/community-race/squads/{squadId}/chat', [CommunityRaceController::class, 'getSquadMessages']);
    Route::post('/community-race/squads/{squadId}/chat', [CommunityRaceController::class, 'storeSquadMessage']);
    Route::get('/duelos', [HubController::class, 'getTeamDuels']);
    Route::post('/duelos', [HubController::class, 'storeTeamDuel']);
    Route::get('/perfil/{id}', [HubController::class, 'getPlayerProfile']);
    Route::get('/equipos', [HubController::class, 'getAllTeams']);
    Route::post('/lab/analizar', [HubController::class, 'analizarDeckLab']);

    // Notificaciones Web Push y recordatorios de deck (Hub PWA)
    Route::post('/push/subscribe', [PushNotificationController::class, 'subscribe']);
    Route::delete('/push/unsubscribe', [PushNotificationController::class, 'unsubscribe']);
    Route::get('/push/pending-deck-reminders', [PushNotificationController::class, 'pendingDeckReminders']);

    // Inscripción, Decks y Arbitraje de Torneos
    Route::post('/torneos/{eventId}/deck', [HubController::class, 'guardarDeck']);
    Route::post('/torneos/{event}/paypal/order', [EventController::class, 'createEventPayPalOrder'])->name('api.events.paypal.order');
    Route::post('/torneos/{event}/paypal/capture', [EventController::class, 'captureEventPayPalOrder'])->name('api.events.paypal.capture');
    Route::get('/torneos/{id}/mi-deck', [TournamentEngineController::class, 'getMiDeck']);
    Route::delete('/torneos/{eventId}/asistencia', [HubController::class, 'cancelarAsistencia']);
    Route::post('/torneos/{eventId}/juez', [HubController::class, 'toggleJudge']);
    Route::post('/torneos/{eventId}/comenzar', [HubController::class, 'comenzarTorneo']);
    Route::get('/torneos/{eventId}/jugadores', [TournamentEngineController::class, 'getJugadoresTorneo']);
    Route::post('/torneos/{eventId}/jugador/add', [TournamentEngineController::class, 'addJugador']);
    Route::post('/torneos/{eventId}/jugador/{userId}/drop', [TournamentEngineController::class, 'dropJugador']);
    Route::post('/torneos/{eventId}/staff/add', [HubController::class, 'addEventHelper']);
    Route::delete('/torneos/{eventId}/staff/{userId}', [HubController::class, 'removeEventHelper']);

    // Motor de Arena en Vivo y Partidas
    Route::get('/torneos/{eventId}/arena', [TournamentEngineController::class, 'getArenaDashboard']);
    Route::post('/torneos/{eventId}/arena/ronda', [TournamentEngineController::class, 'generateRound']);
    Route::post('/torneos/{eventId}/arena/top', [TournamentEngineController::class, 'generateTop']);
    Route::post('/torneos/{eventId}/arena/realeatorizar', [TournamentEngineController::class, 'rerandomizeBracket']);
    Route::post('/torneos/{eventId}/arena/realeatorizar-suizo', [TournamentEngineController::class, 'rerandomizeSwiss']);
    Route::post('/torneos/{eventId}/arena/swap-grupos', [TournamentEngineController::class, 'swapSwissPlayers']);
    Route::post('/torneos/{eventId}/camara/enfocar', [TournamentEngineController::class, 'setCameraFocusMatch']);
    Route::post('/torneos/{eventId}/finalizar', [TournamentEngineController::class, 'finalizeTournament']);
    Route::post('/torneos/duelo-rapido', [TournamentEngineController::class, 'createFastDuel']);

    Route::get('/torneos/partida/{matchId}', [TournamentEngineController::class, 'getMatchDetails']);
    Route::post('/torneos/partida/{matchId}/batalla', [TournamentEngineController::class, 'storeBattle']);
    Route::delete('/torneos/partida/{id}/undo', [TournamentEngineController::class, 'deshacerUltimoRegistro']);
    Route::post('/torneos/partida/{id}/warning', [TournamentEngineController::class, 'asignarWarning']);
    Route::post('/torneos/partida/{matchId}/lock', [TournamentEngineController::class, 'lockMatch']);
    Route::post('/torneos/partida/{matchId}/unlock', [TournamentEngineController::class, 'unlockMatch']);
    Route::post('/torneos/partida/{matchId}/avanzar', [TournamentEngineController::class, 'avanzarPartidaBracket']);
    Route::post('/torneos/partida/{matchId}/victoria-rapida', [TournamentEngineController::class, 'fastWinMatch']);
    Route::post('/torneos/partida/{matchId}/marcador-manual', [TournamentEngineController::class, 'setManualScore']);

    // CRUD de Eventos desde el Hub
    Route::post('/eventos', [EventController::class, 'storeAPI']);
    Route::get('/eventos/{event}', [EventController::class, 'showAPI']);
    Route::put('/eventos/{event}', [EventController::class, 'updateAPI']);
    Route::delete('/eventos/{event}', [EventController::class, 'destroyAPI']);
});

/*
|--------------------------------------------------------------------------
| 3. SUBDOMINIO: SBBL RPG (rpg.sbbl.es)
|--------------------------------------------------------------------------
*/
Route::domain('rpg.' . $dominio)->group(function () {
    // Portada pública y Ranking de Exploradores
    Route::get('/', [RpgController::class, 'landing'])->name('rpg.index');
    Route::get('/home', fn () => redirect()->route('rpg.index'));
    Route::get('/api/explorers-ranking', [RpgProfileController::class, 'getExplorersRanking'])->name('rpg.api.ranking');

    // Rutas protegidas para jugar, configuración, creador de avatar y progreso
    Route::middleware('auth')->group(function () {
        Route::get('/jugar', [RpgController::class, 'play'])->name('rpg.play');
        Route::post('/guardar', [RpgController::class, 'saveProgress'])->name('rpg.save');

        // API interna del RPG
        Route::prefix('api')->group(function () {
            Route::get('/state', [RpgController::class, 'getState'])->name('rpg.api.state');
            Route::post('/save', [RpgController::class, 'saveProgress'])->name('rpg.api.save');
            Route::get('/settings', [RpgProfileController::class, 'getSettings'])->name('rpg.api.settings.show');
            Route::post('/settings', [RpgProfileController::class, 'updateSettings'])->name('rpg.api.settings.update');
            Route::post('/avatar', [RpgProfileController::class, 'updateAvatar'])->name('rpg.api.avatar.update');
            Route::get('/draft-candidates', [RpgProfileController::class, 'getDraftCandidates'])->name('rpg.api.draft-candidates');
            Route::post('/new-game', [RpgProfileController::class, 'startNewGame'])->name('rpg.api.new-game');
            Route::get('/featured-bladers', [RpgController::class, 'getFeaturedBladers'])->name('rpg.api.featured-bladers');
            Route::get('/roamers', [RpgController::class, 'getMapRoamers'])->name('rpg.api.roamers');
            Route::get('/bounties', [RpgController::class, 'getDailyBounties'])->name('rpg.api.bounties');
            Route::post('/bounties/challenge', [RpgController::class, 'challengeBounty'])->name('rpg.api.bounties.challenge');
            Route::post('/map-transition', [RpgController::class, 'transitionMap'])->name('rpg.api.map.transition');
            Route::post('/encounter', [RpgController::class, 'generateEncounter'])->name('rpg.api.encounter');
            Route::post('/encounter/challenge', [RpgController::class, 'challengeSpecific'])->name('rpg.api.encounter.challenge');
            Route::post('/tournament-bracket', [RpgController::class, 'generateTournamentBracket'])->name('rpg.api.tournament-bracket');
            Route::get('/rpg/battle/active', [RpgController::class, 'getActiveBattle'])->name('rpg.api.battle.active');
            Route::post('/rpg/battle/start', [RpgController::class, 'startTurnBattle'])->name('rpg.api.battle.start');
            Route::post('/rpg/battle/auto', [RpgController::class, 'autoResolveBattle'])->name('rpg.api.battle.auto');
            Route::post('/rpg/battle/{id}/round', [RpgController::class, 'playBattleRound'])->whereNumber('id')->name('rpg.api.battle.round');
            Route::post('/rpg/battle/{id}/auto', [RpgController::class, 'autoFinishBattle'])->whereNumber('id')->name('rpg.api.battle.auto-finish');
            Route::post('/recruit/attempt', [RpgController::class, 'attemptRecruit'])->name('rpg.api.recruit.attempt');
            Route::get('/shop/catalog', [RpgController::class, 'getShopCatalog'])->name('rpg.api.shop.catalog');
            Route::post('/shop/buy', [RpgController::class, 'buyShopItem'])->name('rpg.api.shop.buy');
            Route::post('/workshop/upgrade', [RpgController::class, 'upgradeInventoryPart'])->name('rpg.api.workshop.upgrade');
            Route::post('/workshop/repair', [RpgController::class, 'repairTeam'])->name('rpg.api.workshop.repair');
            Route::post('/team/update', [RpgController::class, 'updateTeam'])->name('rpg.api.team.update');

            // Endgame: Modo Nacional (Libre vs España + Draft por Presupuesto de Puntos)
            Route::get('/national/status', [RpgController::class, 'getNationalStatus'])->name('rpg.api.national.status');
            Route::post('/national/free-encounter', [RpgController::class, 'generateNationalFreeEncounter'])->name('rpg.api.national.free');
            Route::post('/national/draft/start', [RpgController::class, 'startNationalDraftBattle'])->name('rpg.api.national.draft.start');
            Route::post('/national/draft/auto', [RpgController::class, 'autoNationalDraftBattle'])->name('rpg.api.national.draft.auto');
        });
    });
});

/*
|--------------------------------------------------------------------------
| 4. ADMINISTRACIÓN DEL MÓDULO RPG (/admin/rpg)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'admin'])->prefix('admin/rpg')->name('admin.rpg.')->group(function () {
    Route::get('/', [RpgAdminController::class, 'index'])->name('index');
    Route::get('/settings', [RpgAdminController::class, 'getSettings'])->name('settings.index');
    Route::put('/settings', [RpgAdminController::class, 'updateSettings'])->name('settings.update');
    Route::get('/users/search', [RpgAdminController::class, 'searchUsers'])->name('users.search');

    Route::get('/featured-bladers', [RpgAdminController::class, 'indexFeaturedBladers'])->name('featured.index');
    Route::post('/featured-bladers', [RpgAdminController::class, 'storeFeaturedBlader'])->name('featured.store');
    Route::put('/featured-bladers/{blader}', [RpgAdminController::class, 'updateFeaturedBlader'])->name('featured.update');
    Route::delete('/featured-bladers/{blader}', [RpgAdminController::class, 'destroyFeaturedBlader'])->name('featured.destroy');

    Route::post('/cache/clear', [RpgAdminController::class, 'clearCache'])->name('cache.clear');
    Route::put('/profiles/{profile}', [RpgAdminController::class, 'updatePlayerProfile'])->name('profiles.update');
    Route::post('/parts/sync', [RpgAdminController::class, 'syncOfficialParts'])->name('parts.sync');
    Route::post('/parts/rebalance', [RpgAdminController::class, 'rebalanceParts'])->name('parts.rebalance');
    Route::put('/parts/bulk', [RpgAdminController::class, 'bulkUpdateParts'])->name('parts.bulk');
    Route::put('/parts/{part}', [RpgAdminController::class, 'updatePartConfig'])->name('parts.update');

    Route::post('/cosmetics', [RpgAdminController::class, 'storeCosmetic'])->name('cosmetics.store');
    Route::put('/cosmetics/{cosmetic}', [RpgAdminController::class, 'updateCosmetic'])->name('cosmetics.update');
    Route::post('/cosmetics/grant', [RpgAdminController::class, 'grantCosmeticToUser'])->name('cosmetics.grant');
});
