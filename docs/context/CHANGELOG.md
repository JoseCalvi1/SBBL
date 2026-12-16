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
