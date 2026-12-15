# Contexto: SBBL RPG

**Subdominio:** `rpg.sbbl.es` (definido en `routes/web.php`) + Administración en `/admin/rpg`.
**Vistas:** `resources/views/rpg/` (`index.blade.php`, `play.blade.php`, `partials/*`, `admin/*`).
**Frontend HD-2D / Overworld:** `public/rpg/js/` (`title-screen.js`, `hd2d-renderer.js`, `overworld-engine.js`, `battle-arena.js`, `asset-loader.js`, `act1-maps.js`, `act2-maps.js`, `act3-maps.js`, `act4-maps.js`) + `public/rpg/assets/` (`manifest.json`, `maps/`, `npcs/`, `paperdoll/`, `portraits/`, `sprites/`, `stadiums/`, `tilesets/`).
**Controladores:** `App\Http\Controllers\Rpg\RpgController`, `RpgProfileController`, `RpgAdminController`.
**Modelos (`app/Models/Rpg/`):** `RpgProfile`, `RpgProgress`, `RpgRecruit`, `RpgInventory`, `RpgActiveBattle`, `RpgFeaturedBlader`, `RpgPartConfig`, `RpgSetting`, `RpgCosmetic`, `RpgUserCosmetic`, `RpgUserSetting`.

## 1. Progresión, Mapas y Pool Comunitario
- **Portada y Ranking:** `rpg.sbbl.es/` (`rpg.index`), `GET /api/explorers-ranking`.
- **Juego (`/jugar`):**
  - Estado y guardado: `GET /api/state`, `POST /api/save` (y `/guardar`), `POST /api/new-game`, `GET /api/draft-candidates`.
  - Avatar y ajustes: `GET/POST /api/settings`, `POST /api/avatar`.
  - **Actos I–IV y Tope de Nivel (`RpgCommunityPoolService`):**
    - Tope de nivel según Sellos (`seals` 0..4, por defecto 15 en Acto I hasta 50 en Acto IV, configurable en `rpg_settings`).
    - Zonas progresivas desde `jerez_plaza` (Nv.1-6) hasta `sevilla_*`, `cordoba_puente`, `granada_mirador`, `malaga_muelle`, `madrid_nacional` y `barcelona_pabellon`.
    - Los NPCs de parques/roamers/torneos se generan combinando `RpgFeaturedBlader` y usuarios reales de SBBL que permitan `allow_as_npc` en `rpg_user_settings`.
  - Navegación y encuentros: `POST /api/map-transition`, `GET /api/roamers`, `GET /api/featured-bladers`, `GET /api/bounties`, `POST /api/bounties/challenge`, `POST /api/encounter`, `POST /api/encounter/challenge`, `POST /api/tournament-bracket`.

## 2. Sistema de Combate (`RpgBattleService`)
- **Modos:** Combate por turnos (`/api/rpg/battle/start`, `/api/rpg/battle/{id}/round`, `/api/rpg/battle/{id}/auto`, `/api/rpg/battle/active`) o resolución automática (`/api/rpg/battle/auto`).
- **Lanzamiento y Movimientos:**
  - `VALID_LAUNCH`: `miss`, `good`, `perfect`.
  - `VALID_MOVES`: `xtreme_dash`, `center_guard`, `counter_rebound`, `signature_move`.
- **Combos Secretos (`SECRET_COMBOS`):** Combinaciones icónicas de Blade + Ratchet + Bit (ej. *Colmillo del Dragón*, *Núcleo Infinito*, *Alas de Fénix*, *Guadaña Equilibrada*, *Muralla de Hierro*, *Mordida Abisal*, *Furia Cobalto*, *Impacto Celeste*, *Aullido Eterno*) que otorgan bonificaciones pasivas de ataque, stamina, defensa, crítico o hype inicial.

## 3. Reclutamiento, Tienda, Taller y Equipo
- **Reclutamiento (`RpgRecruitService`):** `POST /api/recruit/attempt` con contratos (`standard`/`basic`, `pro`, `master`) guardados en `contracts_json`.
  - Cálculo autoritativo en servidor según rareza del rival, multiplicador de contrato y cap máximo (`recruit_max_chance_cap`).
  - Los `judge`, `park_boss` y `tournament_ace` están bloqueados por defecto (`allow_boss_recruitment = false`).
  - Si ya posees al blader (`real_user_id`), sube su afinidad (+1★) y otorga XP en lugar de duplicarlo.
- **Tienda y Taller:** `GET /api/shop/catalog`, `POST /api/shop/buy`, `POST /api/workshop/upgrade`, `POST /api/workshop/repair`, `POST /api/team/update`.

## 4. Endgame: Modo Nacional (`RpgNationalService`)
- Desbloqueo al completar Acto I (`aberracion_vex_defeated` o `seals >= 1`, configurable).
- **Nacional Libre:** `/api/national/free-encounter` (tu deck RPG vs bladers reales de toda España).
- **Nacional Draft por Presupuesto:** `/api/national/draft/start` y `/api/national/draft/auto` (presupuesto base configurable, ej. 100 pts, +15 pts por racha hasta máx. 250 pts, eligiendo piezas de `rpg_parts_config`).

## 5. Administración RPG (`/admin/rpg`, middleware `auth` + `admin`)
- Controlado por `RpgAdminController` y `RpgConfigService` / `RpgPartService`:
  - Ajustes globales (`rpg_settings`, caché 24h), búsqueda de usuarios y edición de `RpgProfile`.
  - Gestión de `RpgFeaturedBlader` (Jueces, Jefes, Ases).
  - Sincronización (`syncOfficialParts` desde `blades`, `ratchets`, `bits`), rebalanceo y edición de `RpgPartConfig` (`point_cost`, stats, rareza, habilitación).
  - Gestión y entrega de cosméticos (`RpgCosmetic`, `RpgUserCosmetic`).
