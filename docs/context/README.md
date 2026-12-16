# Contexto del Ecosistema SBBL (Spanish BeyBattle League)

Este directorio (`docs/context/`) contiene la documentación viva y modular del proyecto SBBL. Su objetivo es mantener contexto completo y actualizado de todos los módulos del ecosistema para trabajar desde cualquier ordenador o sesión.

## Mapa de Archivos de Contexto

| Archivo | Módulo / Ámbito | Subdominio / Rutas |
|---|---|---|
| [WEB_Y_ADMIN.md](WEB_Y_ADMIN.md) | Web Principal, Nacional, Tienda, Pagos y Admin | `sbbl.es`, `nacional.sbbl.es`, `/dashboard`, `/admin` |
| [HUB_TORNEOS_BEYLAB.md](HUB_TORNEOS_BEYLAB.md) | Hub PWA, Motores de Torneo, Arena en Vivo y BeyLab | `hub.sbbl.es`, `/api/*`, `/torneos/*` |
| [FANTASY.md](FANTASY.md) | SBBL Fantasy (Managers, Mercado, Gacha, Tienda no-P2W) | `fantasy.sbbl.es`, `fantasy:weekly-rewards`, `fantasy:monthly-rewards` |
| [RPG.md](RPG.md) | SBBL RPG (Motor HD-2D, Combate, Reclutamiento, Endgame) | `rpg.sbbl.es`, `/admin/rpg` |
| [CONQUISTA_Y_COMMUNITY_RACE.md](CONQUISTA_Y_COMMUNITY_RACE.md) | Juego de Conquista Territorial y Community Race | `conquista.sbbl.es`, `/community-race`, `/api/community-race` |
| [CHANGELOG.md](CHANGELOG.md) | Registro cronológico de cambios y nuevas funcionalidades | Todo el repositorio |

## Arquitectura General del Repositorio

- **Framework:** Laravel 8 (`^8.40`), PHP, Blade, JS vanilla/Alpine y Vue legacy en componentes puntuales (`resources/js/components/`).
- **Base de Datos:** MySQL con claves foráneas estrictas.
- **Configuración central:** `config/sbbl.php` (`season_start` por defecto `2026-09-01`, `blader_month_v2_start` `2026-11-01`, `cron_token`, parámetros de `community_race`).
- **Enrutamiento por subdominios:** Cargado en `app/Providers/RouteServiceProvider.php` bajo middleware `web`:
  - `routes/public.php` → `sbbl.es` y `nacional.sbbl.es`
  - `routes/hub.php` → `hub.sbbl.es`
  - `routes/fantasy.php` → `fantasy.sbbl.es`
  - `routes/conquest.php` → `conquista.sbbl.es`
  - `routes/web.php` → `/cron/*`, `/api/*` compartidos (Hub/Web), visor de torneos (`/torneos/*`), `rpg.sbbl.es` y `/admin/rpg`.
  - `routes/api.php` → API estándar con prefijo `/api` y rate limiter `api` (60 req/min).

## Tareas Programadas (Cron / Artisan)

Definidas en `app/Console/Kernel.php` y también ejecutables vía HTTP protegido con `SBBL_CRON_TOKEN` (`X-Cron-Token` o `?token=`) en `routes/web.php`:
- `game:resolve` (`ResolveGameTurn`) — Domingos 23:59 (resolución de Conquista). Endpoint: `/cron/ejecutar-turno/conquista-modo-manual-SBBLS2`.
- `community-race:draft` (`CommunityRaceDraft`) — Diario 03:00. Endpoint: `/cron/community-race-draft`.
- `community-race:close-month` (`CommunityRaceCloseMonth`) — Día 1 de cada mes 00:10. Endpoint: `/cron/community-race-close`.
- `fantasy:weekly-rewards` (`FantasyWeeklyRewards`) — Endpoint: `/cron/fantasy-weekly`.
- `fantasy:monthly-rewards` (`FantasyMonthlyRewards`) — Endpoint: `/cron/fantasy-monthly`.
- `events:deck-reminders` (`SendEventDeckReminders`) — Cada 10 min (recordatorios Web Push ~1h antes a inscritos sin deck). Endpoint: `/cron/event-deck-reminders`.
- `subscriptions:reset` (`ResetSubscriptions`) — Reinicio de suscripciones.
- `/limpiar-cache` — Limpieza de caché vía `Artisan::call('cache:clear')`.

## Integraciones Transversales

- **Discord (`app/Services/Discord/DiscordNotifier.php`):** Webhooks automáticos (solo activos cuando `APP_ENV=production`) con mapa de menciones regionales `DISCORD_ROLES` y OAuth2 (`DiscordController`).
- **PayPal Business (`app/Services/Payment/PayPalService.php`):** Creación/captura de órdenes para tienda, eventos, rifas, suscripciones (`PayPalController`, `PayPalWebhookController`) y tienda Fantasy.
- **Tesorería (`app/Services/Payment/TreasuryService.php`):** Registro atómico e idempotente (`recordPayPalIncome`) en `treasury_logs` con `lockForUpdate()`, evitando duplicados por `paypal_capture_id` / `paypal_order_id`.
- **Suscripciones (`app/Services/Subscription/SubscriptionService.php`):** Gestión de planes y estados de suscripción.
