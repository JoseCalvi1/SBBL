# Contexto: Conquista Territorial y Community Race

---

## Parte A: Juego de Conquista (`conquista.sbbl.es`)

**Rutas:** `routes/conquest.php`
**Controladores:** `App\Http\Controllers\Game\ConquestController`, `App\Http\Controllers\Game\MarketController`
**Servicio:** `App\Services\Conquest\ConquestService`
**Comando Cron:** `game:resolve` (`ResolveGameTurn.php`) — Domingos 23:59 (también `/cron/ejecutar-turno/conquista-modo-manual-SBBLS2`).
**Vistas:** `resources/views/game/` (`welcome.blade.php`, `map.blade.php`, `market.blade.php`, `news.blade.php`, `history.blade.php`, `faction_stats.blade.php`, `partials/map-svg.blade.php`, `partials/chat.blade.php`).
**Modelos relacionados:** `Zone`, `Team`, `TeamInventory`, `TeamActiveBuff`, `TeamChatMessage`, `WarNews`, `Item`, `WordleWord`, `WordleWinner`.

### Mecánicas de Conquista
- **Ciclos Quincenales (`CYCLE_EPOCH = '2026-01-05'`):** Cada turno dura 2 semanas (semana 1 de preparación/ataque, semana 2 de resolución). Cada ciclo aplica un modificador global (`MODIFIERS`):
  - `supply_fever`: Ruleta Diaria y Wordle dan x2 Lagartos.
  - `total_siege`: Puntos en torneos presenciales valen x1.5 en Conquista.
  - `fortified_wilds`: Zonas neutrales defienden con 30 pts base.
  - `xtreme_blitz`: Bonus por atacar desde provincia fronteriza sube a +30%.
  - `standard_war`: Combate estándar.
- **Mapa de España y Líneas de Suministro:** `ConquestService::ADJACENCY_MAP` define las adyacencias terrestres y marítimas (ej. Baleares, Canarias, Ceuta, Melilla) entre las provincias/zonas.
- **Facciones y Votación:** `/mapa`, `/historial`, `/noticias`, `/faction/choose`, `/faction/stats`, `/votar` (votar zona objetivo de ataque/defensa).
- **Chat de Facción:** `/chat/fetch`, `/chat/send`, `/chat/motd` (mensaje fijado).
- **Mercado Negro, Minijuegos y Tácticas (`MarketController`):**
  - Tienda e inventario de equipo: `/market`, `/market/buy`, `/market/activate`.
  - Ruleta diaria: `/roulette/spin`.
  - Wordle diario: `/market/wordle/store`, `/market/wordle/win`, `DELETE /market/wordle/{id}`.
  - Misiones y Tesorería de equipo: `/market/missions/claim`, `/market/treasury/donate`.
  - Tácticas en mapa: `/market/use-radar`, `/market/use-zone-effect`, `/market/use-blitz`.
- **Admin Conquista:** `POST /admin/force-turn`, `GET /generar-noticias`.

---

## Parte B: Community Race (Ruta de Alianzas)

**Rutas:** `/community-race` (`routes/public.php`), `/api/community-race` y `/api/community-race/squads/{squadId}/chat` (`routes/web.php`).
**Controlador:** `App\Http\Controllers\CommunityRaceController`
**Servicios:** `App\Services\CommunityRace\CommunityRaceService`, `SquadNameGenerator`
**Frontend:** `resources/views/community_race/`, `public/js/community-race-hub.js`
**Comandos Cron:** `community-race:draft` (diario 03:00), `community-race:close-month` (día 1 de cada mes 00:10).
**Modelos:** `CommunityRaceCycle`, `CommunityRaceSquad`, `CommunityRaceSquadMember`, `CommunityRaceSquadMessage`, `CommunityRaceStanding`, `CommunityRacePointLog`.

### Mecánicas de Community Race
- **Ventana Activa:** Enero a Mayo (configurable en `config/sbbl.php` -> `community_race`: `start_month = 1`, `end_month = 5`, `squad_size = 5`, `min_tournaments = 1`, `force_active = false`).
- **Propósito:** Competición mensual paralela por escuadrones equilibrados por nivel y mezcla geográfica. **Cero impacto en el Ranking Nacional.**
- **Drafting y Puntuación:** Los torneos de ranking (`ranking`, `rankingplus`) alimentan el ciclo mensual mediante `PUESTO_MAP`; los miembros cuentan con chat privado por escuadrón.
