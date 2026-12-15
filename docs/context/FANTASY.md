# Contexto: SBBL Fantasy

**Subdominio:** `fantasy.sbbl.es` (`routes/fantasy.php`).
**Vista principal:** `resources/views/fantasy/app.blade.php` (protegida por `auth`).
**Controladores:** `App\Http\Controllers\Api\FantasyController`, `App\Http\Controllers\Api\FantasyShopController`.
**Servicios:** `App\Services\Fantasy\FantasyService`, `FantasyShopService`, `FantasyRewardsService`.
**Modelos:** `FantasyManager`, `FantasyRealPlayer`, `FantasyRoster`, `FantasyItem` (más tablas como `fantasy_event_lineups`, `fantasy_weekly_missions`, `fantasy_achievements`, cosméticos y presets).

## 1. Mecánicas Principales (`FantasyController` + `FantasyService`)
- **Equipo y Alineación:**
  - `GET /api/my-team`, `POST /api/save-lineup`.
  - Al iniciar un torneo de ranking (`events.beys` en `['ranking', 'rankingplus']`), `FantasyService::snapshotLineups($eventId)` toma una foto de los titulares (`status = 'starter'`) en `fantasy_event_lineups` (guardando `users.id`, `fantasy_roster_id`, `is_captain`, `level_multiplier`).
- **Sistema de Puntuación Híbrida (`calculateHybridPoints`):**
  - Si el torneo tiene partidas completadas en `tournament_matches`:
    - `0` victorias reales = `0` puntos Fantasy.
    - Si tiene ≥ 1 victoria: `Base del puesto oficial + (Victorias × 2) + (Xtreme × 1) + ((Burst + Over) × 0.5)`.
  - Si el torneo se cerró manualmente sin partidas en el motor Hub: fallback al puesto oficial.
- **Mercado de Jugadores:**
  - `GET /api/market-players` (métricas cacheadas bajo `fantasy:market_metrics:v2`), `POST /api/buy-player`, `POST /api/sell-player`, `POST /api/bulk-sell`.
  - Ranking e historial: `GET /api/fantasy-ranking`, `GET /api/fantasy-history`.
- **Gacha, Fusión e Ítems:**
  - `POST /api/open-pack` (apertura de sobres de jugadores), `POST /api/fuse-players` (fusión / subida de nivel).
  - `POST /api/open-item-pack`, `POST /api/equip-item`.
  - `POST /api/claim-daily-reward` (recompensa diaria).

## 2. Logros, Misiones y Tienda No-P2W (`FantasyShopController` + `FantasyShopService`)
- **Logros y Misiones Semanales:**
  - `GET /api/achievements`, `POST /api/achievements/claim`.
  - `GET /api/weekly-missions`, `POST /api/weekly-missions/claim`.
- **Tienda 100% No Pay-to-Win (PayPal):**
  - `GET /api/shop-catalog`, `POST /api/shop/paypal/order`, `POST /api/shop/paypal/capture`, `POST /api/cosmetics/equip`.
  - Productos en `FantasyShopService::PRODUCTS` (precios calculados en servidor, `pot_ratio = 1.00` hacia Bote Comunitario tras comisión PayPal, registrados en `TreasuryService`):
    - Packs cosméticos: `pack_theme_reactor` (2.99€), `pack_frame_gold` (2.99€), `pack_cyber_glitch` (1.99€).
    - `season_pass_cosmetic` (4.99€): 5 niveles de cosméticos según puntos Fantasy.
    - `qol_pro_pack` (2.99€): 5 slots de Presets de alineación + Analítica Pro de ROI (`0` ventaja en puntos).
    - Aportaciones libres repetibles: `donation_1` (1€), `donation_3` (3€), `donation_5` (5€).
- **Presets y Analítica Pro:**
  - `GET/POST /api/presets`, `POST /api/presets/{id}/apply`, `DELETE /api/presets/{id}`, `GET /api/analytics-pro`.

## 3. Comandos / Cron de Recompensas
- `fantasy:weekly-rewards` (`App\Console\Commands\FantasyWeeklyRewards`) — `/cron/fantasy-weekly`
- `fantasy:monthly-rewards` (`App\Console\Commands\FantasyMonthlyRewards`) — `/cron/fantasy-monthly`
- Lógica en `FantasyRewardsService.php`.
