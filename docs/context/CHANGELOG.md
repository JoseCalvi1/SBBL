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
