<?php

use App\Http\Controllers\Game\ConquestController;
use App\Http\Controllers\Game\MarketController;
use Illuminate\Support\Facades\Route;

$dominio = env('APP_DOMAIN', 'sbbl.es');

/*
|--------------------------------------------------------------------------
| SUBDOMINIO: JUEGO DE CONQUISTA (conquista.sbbl.es)
|--------------------------------------------------------------------------
*/
Route::domain('conquista.' . $dominio)->group(function () {
    // Públicas
    Route::get('/', [ConquestController::class, 'welcome'])->name('conquest.index');
    Route::get('/home', fn () => redirect()->route('conquest.index'));
    Route::get('/noticias', [ConquestController::class, 'news'])->name('conquest.news');

    // Rutas autenticadas
    Route::middleware('auth')->group(function () {
        Route::get('/mapa', [ConquestController::class, 'map'])->name('conquest.map');
        Route::get('/historial', [ConquestController::class, 'history'])->name('conquest.history');
        Route::post('/votar', [ConquestController::class, 'vote'])->name('conquest.vote');

        // Chat de equipo
        Route::get('/chat/fetch', [ConquestController::class, 'getChatMessages'])->name('chat.fetch');
        Route::post('/chat/send', [ConquestController::class, 'sendChatMessage'])->name('chat.send');
        Route::post('/chat/motd', [ConquestController::class, 'updatePinnedMessage'])->name('chat.update_motd');

        // Facciones
        Route::post('/faction/choose', [ConquestController::class, 'choose'])->name('faction.choose');
        Route::get('/faction/stats', [ConquestController::class, 'stats'])->name('faction.stats');

        // Mercado Negro, Ruleta, Wordle, Misiones, Tesorería y Tácticas
        Route::get('/market', [MarketController::class, 'index'])->name('market.index');
        Route::post('/market/buy', [MarketController::class, 'buy'])->name('market.buy');
        Route::post('/roulette/spin', [MarketController::class, 'spinRoulette'])->name('market.spin');
        Route::post('/market/wordle/store', [MarketController::class, 'storeWordle'])->name('market.wordle.store');
        Route::post('/market/wordle/win', [MarketController::class, 'winWordle'])->name('market.wordle.win');
        Route::delete('/market/wordle/{id}', [MarketController::class, 'deleteWordle'])->name('market.wordle.delete');
        Route::post('/market/use-radar', [MarketController::class, 'useRadar'])->name('market.use_radar');
        Route::post('/market/activate', [MarketController::class, 'activate'])->name('market.activate');
        Route::post('/market/missions/claim', [MarketController::class, 'claimMission'])->name('market.missions.claim');
        Route::post('/market/treasury/donate', [MarketController::class, 'donateTreasury'])->name('market.treasury.donate');
        Route::post('/market/use-zone-effect', [MarketController::class, 'useZoneEffect'])->name('market.use_zone_effect');
        Route::post('/market/use-blitz', [MarketController::class, 'useBlitz'])->name('market.use_blitz');

        // Administración de Conquista
        Route::post('/admin/force-turn', [ConquestController::class, 'forceResolve'])->name('admin.force_resolve');
        Route::get('/generar-noticias', [ConquestController::class, 'generateTestNews'])->name('admin.generate_news');
    });
});
