# Contexto: Web Principal, Nacional, Tienda y Panel Admin

**Rutas:** `routes/public.php` (subdominios `$dominio` = `sbbl.es` y `nacional.$dominio`).

## 1. Portal Público y Nacional (`InicioController`, `ArticleController`, `VideoController`, `ChatController`)
- **Portada e Información:** `/`, `/home`, `/all-events`, `/eventos` (`events.index`, AJAX `events.fetch`), `/rules`, `/policy-privacy`, `/aviso-legal`, `/politica-cookies`, `/contact-us` (`/contacto`), `/random-combo-generator`, `/copa-3-to-1`, `/entrevistas`, `/salon-de-la-fama-beyblade`, `/resumen-semanal`, `/combates`, `/planes` (`/subscriptions` redirige 301 a `planes.index`).
- **Nacional (`nacional.sbbl.es` y `/nacional/*`):**
  - `nacional.sbbl.es/` y `nacional.sbbl.es/{year}` (`2025`, `2026`): galerías de fotos locales o en servidor (`/home/sbbleso/www/nacional/fotos/{year}`).
  - `sbbl.es/beyblade-nacional-españa` y `sbbl.es/nacional/ranking`: páginas y ranking nacional.
- **Blog y Multimedia:** `/blog`, `/blog/{custom_url}`, creación/edición de artículos (`ArticleController`); subida de vídeos (`VideoController`) y chat por evento (`/chat/messages/{eventId}`).

## 2. Eventos, Torneos y Meta (`EventController`, `TournamentResultController`, `EventPolicy`)
- **CRUD y Gestión de Eventos:** `/events/*`, asistencia (`assist`, `addAssist`, `noassist`), cambios de estado (`estadoTorneo`, `actualizarStatus`), actualización de puestos/puntuaciones (`updatePuestos`, `actualizarPuntuaciones`), pagos de inscripción vía PayPal (`/events/{event}/paypal/order` y `capture`), reseñas de evento y de árbitros (`EventReview`, `EventJudgeReview`).
- **Autorización y Cierre (`EventPolicy`):** Todas las rutas de mutación de eventos y resultados en `routes/public.php` están protegidas por middleware `auth` y validadas con `EventPolicy`. En estados finales (`COMPLETED`, `CLOSED`, `INVALID`), **solo `admin`** puede editar/eliminar el evento, modificar puestos, cambiar estados o alterar decks; `actualizarPuntuaciones` requiere `validateScores` (`admin`/`juez` antes de `CLOSED`).
- **Resultados y BeyLab Web:**
  - Registro de decks de torneo (`/event/{eventId}/results`) y duelos (`/versus/{versusId}/results`).
  - Vistas de estadísticas: `/beyblade-database/beyblade-stats`, `/beyblade-database/stats`, `/beyblade-database/separate-stats`, `/beyblade-database/rankingstats`.
  - Endpoints AJAX de telemetría/BeyLab (`TournamentResultController` + `BeyLabService`): `lab-analyze`, `tournament/{eventId}`, `combo-trend`, `player-h2h`, `player-decks`.

## 3. Perfiles, Rankings, Retos, Trofeos y Equipos
- **Perfiles (`ProfileController`):** `/profiles`, `/rankings`, `/ranking-splits`, `/community-race`, `/wrapped/{profile}`, exportación CSV, tarjetas de torneo, `/bladers/{id}/details`, `/blader/{slug}` (perfil público).
- **Retos y Trofeos:** `ChallengeController` (`/challenges`) y `TrophyController` (`/trophy/assign`, `/trophies/*`).
- **Duelos y Clanes:**
  - `VersusController`: duelos individuales (`/all-versus`, `/versus/*`, puntuación masiva e invalidación) y modo Generations (`/generations`, `/gversus`).
  - `TeamController` e `InvitationController`: equipos/clanes (`/equipos`, `/equipos-ranking`, gestión de miembros, capitanes e invitaciones).
  - `TeamsVersusController`: duelos entre equipos (`/all-teams-versus`, `/teams-versus/*`), edición/resolución/invalidación/borrado restringido a `admin`/`juez`/`arbitro` con recálculo transaccional de `points_x3`.

## 4. Enciclopedia y Colección de Piezas (`BeybladeDatabaseController`, `BeybladeCollectionController`)
- **Base de Datos de Piezas:** `/beyblade-database`, `/beyblade-database/beyblades`, `/beyblade-database/parts`.
- **Modelos de piezas:** `BeybladeDatabase`, `Blade`, `Ratchet`, `Bit`, `OverBlade`, `AssistBlade`.
- **Colección Personal:** `/beyblade-database/collection` (`BeybladeCollection`) con CRUD, cantidades y borrado masivo.
- **CRUD de partes:** rutas `/partes/{type}/*`, `/beyblades/*` (con `DELETE`), `/blades/*` (con `DELETE`), `/ratchets/*` (con `DELETE`), `/bits/*` (con `DELETE`), `/overBlades/*` (con `DELETE`), `/assistBlades/*` (con `DELETE`).

## 5. Tienda, Carrito, Rifas, Discord y Cuenta
- **Tienda y Carrito (`CarritoController`, `ProductoController`):** `/tienda`, `/carrito`, `/carrito/add|update|remove/{producto}`, flujo PayPal (`/carrito/paypal/order`, `capture`, `success`, `cancel`). Modelos: `Producto`, `Tienda`, `Carrito`, `CarritoProducto`, `ShopSetting`.
- **Suscripciones y Webhooks:** `PayPalController@confirm`, `PayPalWebhookController@handle`, `PlanController`.
- **Rifas (`TicketController`):** `/tickets/buy`, `/paypal/order`, `/paypal/capture`, `/tickets/my`.
- **Cuenta y Discord:** `/auth/discord/redirect|callback` (`DiscordController`), `/account/email` y `/account/password` (`AccountController`).

## 6. Panel de Administración (`/dashboard` y `/admin`)
- **Vistas Staff/Generales (`/dashboard/*`):** `dashboard`, `events`, `versus`, `teams-versus`, `teams`, `beyblade-parts`, `beyblades`, `reviews`.
- **Exclusivo Middleware `admin` (`auth` + `admin`):**
  - **Inventario (`Admin\InventoryController`):** `/dashboard/admin/inventory`, `/admin/inventory/*` (`InventoryCategory`, `InventoryItem`).
  - **Tesorería (`Admin\TreasuryController`):** `/dashboard/admin/treasury`, `documents`, ingresos/gastos, reembolsos, reset de periodo y export CSV (`TreasuryLog`).
  - **Clasificatorios (`Admin\QualifierController`):** `/dashboard/admin/clasificatorios`.
  - **Rifas y Sorteo (`Admin\RaffleController`, `TicketController`):** `/dashboard/admin/raffles`, `/sorteo` (bombo de ganadores y reset).
  - **Suscripciones, Roles y Puntos:** gestión de `subscriptions`, `profiles.updateRoles`, limpieza de historial, `profiles.indexAdmin`, `profiles.indexAdminX`, importación CSV nacional (`/nacional/importar`).
  - **Trofeos, Productos, Anuncios y Pedidos (`Admin\PedidoController`):** CRUD de `trophies` y `productos`, anuncios (`/dashboard/admin/announcements`), y gestión de pedidos (`/dashboard/pedidos/*`).
