# Contexto: SBBL Hub PWA, Motores de Torneo y BeyLab

**Subdominio:** `hub.sbbl.es` (`routes/hub.php`) + endpoints compartidos en `routes/web.php`.
**Frontend:** `resources/views/hub/` (`app.blade.php`, `bracket.blade.php`, `tv.blade.php`, `modals/*`, `partials/*`) y `public/js/hub.js`, `public/js/stats.js` (fuentes en `resources/js/`).

## 1. Hub PWA (`HubController`)
- `hub.sbbl.es/` carga la SPA/PWA operativa (`hub.index`, protegida por `auth`).
- Endpoints compartidos (`/api/*` en `routes/web.php`, protegidos por `auth`):
  - Datos de referencia: `/api/torneos`, `/api/piezas`, `/api/regiones`, `/api/meta`, `/api/ultimo-deck`, `/api/ranking`, `/api/ranking-equipos`, `/api/equipos`, `/api/perfil/{id}`.
  - Duelos de equipos desde Hub: `GET/POST /api/duelos`.
  - CRUD de eventos desde Hub: `GET/POST/PUT/DELETE /api/eventos`.
  - Inscripción y staff: guardar deck (`/api/torneos/{eventId}/deck`), PayPal de evento (`/api/torneos/{event}/paypal/order|capture`), cancelar asistencia, toggle juez, comenzar torneo, añadir/quitar staff (`/api/torneos/{eventId}/staff/*`).
  - **Notificaciones Web Push y recordatorio in-app (`PushNotificationController`, `PushSubscription`, `SendEventDeckReminders`):**
    - `POST /api/push/subscribe`, `DELETE /api/push/unsubscribe`, `GET /api/push/pending-deck-reminders`.
    - Botón toggle en cabecera del Hub (`#btnPushToggle` en `header.blade.php`) para activar/desactivar avisos por dispositivo; banner in-app (`#deckReminderBanner` en `banners.blade.php`) si falta ≤ 60 min y no hay deck registrado; deep link `?openDeck=ID` desde `public/sw.js`.
    - Claves VAPID en `config/sbbl.php` (`webpush`) y control anti-duplicados `deck_reminder_sent_at` en `assist_user_event`.

## 2. Motores de Torneo y Arena en Vivo (`TournamentEngineController`)
- **Visores públicos:**
  - `/torneos/{eventId}/cuadro` (`torneo.bracket`)
  - `/torneos/{eventId}/tv` (`torneo.tv` — Stadium TV)
  - `/torneos/{eventId}/camara` (`torneo.camera` — Modo Cámara Multi-Móvil para trípode, soporta canales `?cam=1..4` con selector desplegable) + `/api/torneos/{eventId}/camara/estado?cam=N` (polling ligero cada 2 s) + `POST /api/torneos/{eventId}/camara/enfocar` (`match_id` + `cam`, protegido por `manageArena`).
  - `/api/torneos/{eventId}/clasificacion` y `/api/torneos/{eventId}/cuadro/html`
- **Servicios de Torneo (`app/Services/Tournament/`):**
  - `SwissEngine.php`: emparejamientos Suizo sin repetición y lógica de desempate.
  - `DoubleEliminationEngine.php`: cuadros de Doble Eliminación (Winners/Losers/Grand Finals).
  - `StandingsService.php`: cálculo unificado de clasificación y desempates.
  - `QualifierService.php`: reglas de clasificatorios al Nacional (`MIN_RANKINGS_FOR_DISCOUNT = 6`, tarifas `FEE_FIRST_ATTEMPT = 15.00`, `FEE_RETRY_ATTEMPT = 5.00`, `FEE_NO_RANKINGS = 25.00`, detección de ya clasificados por puesto `primero`/`segundo` en `clasificatorio` de temporada).
- **Control de Arena en Vivo (`/api/torneos/*`):**
  - Dashboard de arena (`/arena`), generar ronda (`/arena/ronda`), generar Top Cut (`/arena/top`), realeatorizar bracket o suizo, intercambiar grupos suizos (`/arena/swap-grupos`), finalizar torneo (`/finalizar`), duelo rápido (`/duelo-rapido`), añadir/drop jugadores.
  - **UX Móvil Horizontal y Wake Lock (Fase 0):** `#arbitrajeModal` y `#batallaModal` (`resources/views/hub/modals/arbitraje.blade.php`, `batalla.blade.php`, `app.blade.php`) adaptados a modo horizontal en móviles (`@media (orientation: landscape) and (max-height: 540px)` con layout de 2 columnas en `#batallaModal`) y gestor `Screen Wake Lock` (`acquireHubWakeLock`/`releaseHubWakeLock` en `hub.js`) activo durante arbitraje y batallas.
  - **Cámara Local, Grabación y VAR Instantáneo (Fases 1 y 2):** módulo `resources/js/hub-camera.js` (`public/js/hub-camera.js`) + modales `resources/views/hub/modals/camera_var.blade.php` (`#varReplayModal` y `#cameraFramingModal`) integrados en `#arbitrajeModal` y `#batallaModal`. Detección automática de códec Android/iOS (`mp4`/`webm`), compositor `<canvas>` opcional en directo (`MARCADOR ON/OFF`) con marcador SBBL, banner temporal de final (`Spin`/`Over`/`Burst`/`Xtreme`), faldón de espera entre rondas y logo SBBL; buffer circular VAR de 12–24 s con cámara lenta (`0.25x`/`0.5x`/`1x`) y descarga de clip sin cortar la grabación principal; y flujo diferenciado: **duelos de equipos** grabados y descargados partida a partida; **torneos ranking individuales** grabados de forma continua a nivel de torneo con auto-segmentación cada 25 min y exportación automática de `Capitulos_*.txt` para YouTube.
  - Control por partida (`/api/torneos/partida/{matchId}`): registrar batalla (`storeBattle`), deshacer último registro (`undo`), asignar warning (`warning`), bloquear/desbloquear partida (`lock`/`unlock`), avanzar bracket, victoria rápida y marcador manual.
  - **Regla crítica:** operaciones de arena usan transacciones atómicas (`DB::transaction` + `lockForUpdate()`). `tournament_matches` usa `winner_id` (FK `users`) para individual y `winner_team_id` (FK `teams`) para equipos.
  - **Política de permisos (`App\Policies\EventPolicy` + `Event::isLocked()`):**
    - Estados finales bloqueados (`COMPLETED`, `CLOSED`, `INVALID`): **solo `admin`** puede editar arena/partidas, decks, metadatos, puestos o staff.
    - Estados activos/intermedios (`OPEN`, `LIVE`, `PENDING`, `REVIEW`): `admin`, `juez`, `arbitro`, `revisor`, ayudantes asignados (`judges()`) o creador (`created_by`, salvo equipos/express) pueden gestionar la arena; el jugador normal solo puede editar su propio deck en `OPEN`.
  - **Puntuación oficial (`match_battles`):** `spin` (1 pt), `over` (2 pts), `burst` (2 pts), `xtreme` (3 pts).

## 3. Módulo BeyLab (`app/Services/Analytics/BeyLabService.php`)
- Lógica unificada entre Hub (`/api/lab/analizar`) y Web (`/beyblade-database/stats/lab-analyze` + endpoints AJAX de tendencia, H2H y decks).
- Queries parametrizadas con caché de 10 minutos, comparativa de combos, desglose por tipo de finalización, tier lists y matriz H2H consolidada.
- Respeta el filtro de temporada `config('sbbl.season_start')` (`2026-09-01`) salvo consulta histórica explícita.
