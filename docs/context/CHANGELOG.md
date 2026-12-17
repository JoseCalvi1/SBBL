# Registro de Cambios y Evolución (Changelog de Contexto)

> **Instrucción:** Añadir una entrada aquí cada vez que se modifique un módulo, se creen rutas/modelos/servicios nuevos o se cambie lógica de negocio, manteniendo actualizados también los archivos específicos de `docs/context/`.

---

## 2026-12-15 — Inicialización del Sistema de Contexto
- Análisis completo del repositorio SBBL (Web Principal, Nacional, Hub PWA, Motores de Torneo, BeyLab, Fantasy, RPG, Conquista, Community Race, Tienda/PayPal/Tesorería y Panel Admin).
- Creación de `docs/context/` (`README.md`, `WEB_Y_ADMIN.md`, `HUB_TORNEOS_BEYLAB.md`, `FANTASY.md`, `RPG.md`, `CONQUISTA_Y_COMMUNITY_RACE.md`, `CHANGELOG.md`).
- Actualización de `GEMINI.md` con el índice de contexto y la regla obligatoria de mantener estos documentos sincronizados tras cada cambio.

## 2026-12-15 — Corrección de guardado de perfil y seeder de datos demo
- **`ProfileController@update` y `resources/views/profiles/edit.blade.php`:** `marco` pasa a ser `nullable` con fallback al marco actual o `'Marcos/BaseBlue.png'`; añadida alerta global de errores de validación, apertura automática de la pestaña `visual` ante errores visuales y compatibilidad con prefijo `upload-profiles/`.
- **`database/seeders/DemoLeagueSeeder.php`:** nuevo seeder idempotente para poblar bladers, perfiles/rankings, equipos (`accepted`), eventos de temporada activa, combos, partidas/batallas para BeyLab y suscripciones de prueba.

## 2026-12-15 — Corrección de Duelos de Equipos y CRUD de Piezas
- **Duelos de Equipos (`TeamsVersusController`, `TeamsVersus`, `teams_versus/edit.blade.php`, `teams_versus/index.blade.php`, `teams_versus/all.blade.php`):**
  - Añadido `$fillable` en `TeamsVersus` para permitir creación desde `HubController@storeTeamDuel`.
  - Protegidas las acciones de gestión (`index`, `edit`, `update`, `puntuarDuelo`, `invalidate`, `destroy`) para `admin`/`juez`/`arbitro`.
  - Corregido `destroy` (`points_x` -> `points_x3`), `puntuarDuelo` (control atómico `OPEN` y empates) y `update` (recálculo transaccional de `points_x3` al cambiar equipos, marcador o estado).
  - Corregida vista `edit.blade.php` (`team_id_1`/`team_id_2`, `matchup`, campos `url` y `status`, estilo oscuro y regreso al panel) y accesos null-safe en `all.blade.php`.
- **CRUD de Piezas (`BeybladeDatabaseController`, `routes/public.php`, `indexPartes.blade.php`, `indexBeys.blade.php`):**
  - Migrados los modales de eliminación a atributos Bootstrap 5 (`data-bs-toggle`, `data-bs-target`, `data-bs-dismiss`).
  - Añadidas rutas `DELETE` para `/beyblades/{id}`, `/blades/{id}`, `/ratchets/{id}`, `/bits/{id}`, `/overBlades/{id}` y `/assistBlades/{id}`, además de corregir el orden de parámetros y normalización en `BeybladeDatabaseController@destroy`.
  - Corregidos `data-type` (`assistblades`, `overblades`, `beyblades`), alertas de sesión en vistas y typo de `recolor` en `updateBit`.

## 2026-12-15 — Notificaciones Web Push y Recordatorio In-App de Deck en el Hub PWA
- **Base de datos y modelo:** migración `2026_12_15_183000_create_push_subscriptions_and_deck_reminders.php` (tabla `push_subscriptions` + columna `deck_reminder_sent_at` en `assist_user_event`) y modelo `App\Models\PushSubscription`.
- **Backend y Cron:** `PushNotificationController` (`/api/push/subscribe`, `/api/push/unsubscribe`, `/api/push/pending-deck-reminders`), servicio `App\Services\Push\WebPushService` (PHP puro con `openssl` + `Guzzle`, sin dependencias extra de Composer), comando `events:deck-reminders` (`SendEventDeckReminders`) cada 10 min en `Kernel.php`, ruta `/cron/event-deck-reminders` protegida por `SBBL_CRON_TOKEN`, y configuración `webpush` (VAPID) en `config/sbbl.php`.
- **PWA / Frontend Hub:** `public/sw.js` actualizado con listeners `push` y `notificationclick` (abre `/?openDeck=ID`); toggle activar/desactivar avisos en `hub/partials/header.blade.php`, banner in-app de recordatorio en `hub/partials/banners.blade.php`, exposición de `vapidPublicKey` en `hub/scripts.blade.php` y lógica completa en `public/js/hub.js` y `resources/js/hub.js`.

## 2026-12-16 — Soporte Multi-Cámara Remota por Canales (`CAM 1` a `CAM 4`)
- **Backend (`TournamentEngineController.php`):** `showCameraMode`, `setCameraFocusMatch` y `getCameraState` soportan parámetro `cam` (`1..6`, clave de caché independiente `sbbl_camera_focus_{eventId}_cam_{N}`, con fallback automático de mesa activa reservado a `CAM 1`).
- **Frontend (`camera.blade.php`, `batalla.blade.php`, `resources/js/hub.js`, `public/js/hub.js`):** añadido selector desplegable `CAM 1`–`CAM 4` en la vista `/camara` (actualiza `?cam=` en la URL) y selector compacto `C1`–`C4` junto al botón de enfoque en `#batallaModal` para dirigir cada mesa a su trípode independiente.

## 2026-12-16 — Fase 3: Vista Multi-Móvil de Cámara en Trípode (`/torneos/{eventId}/camara`)
- **Backend y Rutas (`routes/web.php`, `app/Http/Controllers/TournamentEngineController.php`):**
  - Añadidas rutas `GET /torneos/{eventId}/camara` (`torneo.camera`), `GET /api/torneos/{eventId}/camara/estado` y `POST /api/torneos/{eventId}/camara/enfocar` (protegido por `EventPolicy::manageArena`, estado de mesa enfocada en `Cache` con fallback automático a partida activa).
- **Vista dedicada (`resources/views/hub/camera.blade.php`):**
  - Interfaz a pantalla completa para móvil en trípode reutilizando `hub-camera.js` y `camera_var.blade.php`: visor con overlay `<canvas>` sincronizado cada 2 s con los puntos metidos desde otros móviles, descarga automática al finalizar duelos de equipos, grabación continua + capítulos en torneos individuales, VAR en cámara lenta y **Modo Ahorro de Pantalla** para reducir calor y batería.
- **Integración en Hub (`arbitraje.blade.php`, `batalla.blade.php`, `resources/js/hub.js`, `public/js/hub.js`):**
  - Botón `2º MÓVIL` (`abrirModoCamaraRemota()`) en `#arbitrajeModal` (copia enlace y abre `/camara`) y botón de mira `enfocarPartidaEnCamara()` en `#batallaModal` para fijar la mesa activa en el móvil del trípode.

## 2026-12-16 — Fase 2: Overlay `<canvas>` del Marcador SBBL en Directo sobre el Vídeo
- **Compositor en vivo (`resources/js/hub-camera.js`, `public/js/hub-camera.js`):**
  - Añadido compositor `<canvas>` con `captureStream(30)` + mezcla de pistas de audio de `getUserMedia`, manteniendo bloqueada la relación de aspecto inicial sin deformar si gira el dispositivo.
  - Dibujo del marcador SBBL en directo sobre el vídeo: barra superior P1 vs P2 con puntuaciones, ronda/duelo, banner flash de 3,2 s al anotar (`SPIN +1`, `OVER +2`, `BURST +2`, `XTREME +3`), faldón de espera entre rondas en torneos individuales y marca de agua `/images/logo_new.png`.
- **UI y hooks (`resources/views/hub/modals/camera_var.blade.php`, `resources/js/hub.js`, `public/js/hub.js`):**
  - Añadido botón toggle `MARCADOR ON/OFF` (`HubCamera.toggleOverlay()`) en `#cameraFramingModal` y paso de `p1Score`, `p2Score` y `finishType` desde `abrirBatalla` y `guardarBatalla`.

## 2026-12-16 — Fase 1: Motor de Cámara Local, VAR Instantáneo y Capítulos YouTube en el Hub PWA
- **Nuevo módulo JS (`resources/js/hub-camera.js`, `public/js/hub-camera.js`, `webpack.mix.js`, `resources/views/hub/scripts.blade.php`):**
  - `window.HubCamera`: captura de cámara trasera (`720p@60fps` / `1080p@30fps`, toggle audio, detección automática de códec `video/mp4` en iOS y `video/webm`/`mp4` en Android, integración con `Wake Lock`).
  - **VAR Instantáneo sin cortar grabación:** buffer circular de doble segmento con cabeceras válidas (12–24 s en RAM), reproductor en cámara lenta (`0.25x`, `0.5x`, `1x`, saltos `±0.4s`/`-3s`) y botón de descarga de clip VAR.
  - **Flujo diferenciado:** grabación duelo a duelo con descarga automática al finalizar para **duelos de equipos** (`is_team_match`); grabación continua de torneo desde `#arbitrajeModal` para **torneos ranking individuales** (`!is_team_event`) con auto-corte seguro cada 25 min y generación automática de `Capitulos_*.txt` para YouTube.
- **Vistas y hooks (`resources/views/hub/modals/camera_var.blade.php`, `arbitraje.blade.php`, `batalla.blade.php`, `app.blade.php`, `resources/js/hub.js`):**
  - Añadidos `#varReplayModal`, `#cameraFramingModal`, barra de cámara en `#arbitrajeModal`, barra compacta con mini-visor plegable en `#batallaModal` y hooks de ciclo de vida en `hub.js`.

## 2026-12-16 — Fase 0: Adaptación Horizontal (Landscape) y Screen Wake Lock en el Hub PWA
- **Vistas Hub (`resources/views/hub/app.blade.php`, `modals/arbitraje.blade.php`, `modals/batalla.blade.php`):**
  - Añadidas reglas `@media (orientation: landscape) and (max-height: 540px)` para expandir `#arbitrajeModal` en móviles horizontales y transformar `#batallaModal` en un layout de 2 columnas (`#batallaLeftPane` con marcador/log y `#batallaRightPane` con botonera táctil) sin afectar al diseño vertical ni a escritorio.
- **JavaScript Hub (`resources/js/hub.js`, `public/js/hub.js`):**
  - Implementado gestor de `Screen Wake Lock` (`acquireHubWakeLock`, `releaseHubWakeLock`, re-adquisición en `visibilitychange`) activado automáticamente al abrir `#arbitrajeModal` y `#batallaModal`.

## 2026-12-16 — Política Unificada de Permisos de Torneos y Bloqueo de Torneos Cerrados (`EventPolicy`)
- **Modelo y Policy (`App\Models\Event`, `App\Policies\EventPolicy`, `AuthServiceProvider`):**
  - Añadidos `Event::LOCKED_STATUSES` (`COMPLETED`, `CLOSED`, `INVALID`), `Event::isLocked()` y `Event::isTeamEvent()`.
  - Creada `EventPolicy` centralizando permisos de arena, desbloqueo de mesas, inicio, edición/borrado CRUD, gestión de staff, decks, puestos, cambios de estado y validación de puntuaciones. En estados finales (`COMPLETED`, `CLOSED`, `INVALID`), **solo `admin`** puede editar.
- **Hub (`TournamentEngineController`, `HubController`, `public/js/hub.js`, `resources/js/hub.js`):**
  - Delegadas todas las comprobaciones de `canManageEvent`, `unlockMatch`, `getJugadoresTorneo`, `getTorneos`, `guardarDeck`, `comenzarTorneo`, `toggleJudge`, `addEventHelper` y `removeEventHelper` a `EventPolicy`, evitando alteraciones post-cierre sobre estadísticas de BeyLab.
  - Bloqueo visual de edición de deck propio en `hub.js` cuando el torneo está en `LIVE`, `PENDING`, `REVIEW`, `COMPLETED`, `CLOSED` o `INVALID`.
- **Web (`routes/public.php`, `EventController`, `TournamentResultController`, `events/show.blade.php`, `events/index.blade.php`):**
  - Agrupadas todas las rutas de mutación de eventos/decks bajo middleware `auth` y aplicadas autorizaciones `EventPolicy` en `edit`, `update`, `destroy`, `addAssist`, `updatePuestos`, `actualizarPuntuaciones`, `estadoTorneo`, `actualizarStatus`, `updateVideo`, `updateAPI`, `destroyAPI` y `TournamentResultController@store`.
  - Añadida batería de pruebas unitarias en `tests/Unit/EventPolicyTest.php`.
