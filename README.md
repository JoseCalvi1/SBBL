# SBBL — Spanish BeyBattle League

Plataforma web, Hub operativo de torneos, módulo BeyLab, Conquista, Fantasy y RPG de la **Spanish BeyBattle League**.

---

## Requisitos del entorno

* **PHP:** `^8.0` (recomendado `8.0.x`) con extensiones estándar de Laravel (`pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `gd`).
* **Base de datos:** MySQL 5.7+ / 8.0+ (o MariaDB equivalente).
* **Composer:** `2.x`
* **Node.js:** Recomendado **Node 16 o 18 LTS** (el proyecto usa `laravel-mix ^6.0.49` + `sass ^1.32`). Si usas una versión muy reciente de Node (20+), puede requerir `NODE_OPTIONS=--openssl-legacy-provider` o `nvm` para compilar con `npm run dev`.
* **Servidor web local con soporte de subdominios:** Se recomienda **Laragon** (en Windows, crea automáticamente VirtualHosts `*.test`) o **Docker / Laravel Sail** / Apache + VirtualHosts manuales.

> ⚠️ **Importante:** No uses `php artisan serve` (`127.0.0.1:8000`). SBBL utiliza enrutamiento por subdominios (`Route::domain(...)`) y cookies compartidas (`SESSION_DOMAIN=.sbbl.test`).

---

## Instalación en local (paso a paso)

### 1. Clonar e instalar dependencias
```bash
git clone <URL_DEL_REPOSITORIO> SBBL
cd SBBL
composer install
npm install
npm run dev
```

### 2. Configurar variables de entorno
```bash
cp .env.example .env
php artisan key:generate
php artisan storage:link
```
Edita `.env` con tus datos locales de MySQL (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`).
* Si necesitas credenciales de desarrollo compartidas (Discord OAuth, PayPal Sandbox, etc.), pídelas por privado al responsable del proyecto.
* En local se recomienda mantener `APP_ENV=local`, `BROADCAST_DRIVER=log` y `MAIL_MAILER=log`.

### 3. Configurar subdominios locales (`hosts`)
Añade las siguientes líneas al archivo `hosts` de tu sistema operativo (`C:\Windows\System32\drivers\etc\hosts` en Windows como Administrador, o `/etc/hosts` en Linux/macOS):

```text
127.0.0.1 sbbl.test
127.0.0.1 hub.sbbl.test
127.0.0.1 conquista.sbbl.test
127.0.0.1 fantasy.sbbl.test
127.0.0.1 nacional.sbbl.test
127.0.0.1 rpg.sbbl.test
```

Asegúrate de que tu servidor web (Laragon/Apache/Nginx) apunta todos esos dominios a la carpeta `public/` del proyecto.
* En **Laragon**, basta con activar *Auto virtual hosts* y/o añadir los alias en el `.conf` del sitio.

### 4. Base de datos
Crea una base de datos vacía llamada `sbbl` en MySQL y ejecuta:
```bash
php artisan migrate --seed
```
Seeders adicionales disponibles según el módulo que vayas a probar:
```bash
php artisan db:seed --class=RpgDatabaseSeeder
php artisan db:seed --class=FantasyTestDataSeeder
```
*(Alternativamente, puedes importar un dump `.sql` de pruebas proporcionado por el equipo).*

---

## Flujo de trabajo en equipo (Git + IA)

1. **Nunca trabajes directamente sobre `master`:** Crea siempre una rama desde `master` actualizado:
   ```bash
   git checkout master
   git pull origin master
   git checkout -b feat/nombre-de-tu-tarea
   ```
   Usa prefijos claros: `feat/...`, `fix/...`, `refactor/...`.
2. **Pull Requests:** Cuando termines tu tarea, sube tu rama (`git push -u origin feat/...`) y abre un Pull Request hacia `master` para revisión.
3. **Archivos locales e IDE:** `.env`, `/vendor`, `/node_modules`, `/.vscode` y `/.idea` están ignorados en `.gitignore`. Cada desarrollador puede usar su propio editor y asistente de IA libremente.
4. **Contexto para asistentes de IA:** El archivo [GEMINI.md](GEMINI.md) documenta la arquitectura, subdominios, motores de torneo, BeyLab y reglas de negocio críticas. Mantenlo como referencia para cualquier asistente de IA.
