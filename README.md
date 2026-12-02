# Protección Animal de Carrizal

Aplicación web desarrollada con **Laravel 12**, **PHP 8.5** y **PostgreSQL** para la gestión integral de protección animal. Incluye tres portales con permisos diferenciados:

- **Ciudadano:** registro y gestión de animales, solicitudes, reportes, campañas, notificaciones y soporte.
- **Director:** gestión de solicitudes y reportes, programación de inspecciones, campañas, censo animal, controles veterinarios, vacunación antirrábica y soporte.
- **Administrador:** gestión de usuarios y roles, auditoría, soporte y herramientas de administración y respaldo.

La autenticación incluye registro, inicio y cierre de sesión, recuperación y restablecimiento de contraseña, autenticación con Google (para cuentas existentes) y **verificación obligatoria del correo electrónico** para acceder a los portales protegidos.

La aplicación no ofrece exportaciones CSV ni carga o uso de firmas o sellos institucionales. Las constancias y avales aprobados se pueden imprimir o guardar como PDF desde el navegador.

## Requisitos

- PHP 8.5 con extensiones PDO PostgreSQL, OpenSSL, Mbstring, Tokenizer, XML, Ctype, JSON, Fileinfo y Curl.
- Composer 2.
- PostgreSQL 14 o superior.

## Instalación

1. Descomprime el proyecto y abre una terminal en la carpeta raíz.
2. Instala las dependencias:
   ```bash
   composer install
   npm ci
   ```
3. Copia `.env.example` como `.env` y configura la conexión PostgreSQL, correo SMTP y demás variables del entorno.
4. Genera la clave de aplicación:
   ```bash
   php artisan key:generate
   ```
5. Antes del primer seed, configura `INITIAL_ADMIN_NAME`, `INITIAL_ADMIN_LAST_NAME`, `INITIAL_ADMIN_CEDULA`, `INITIAL_ADMIN_EMAIL` y `INITIAL_ADMIN_PASSWORD` en `.env`. La contraseña debe tener al menos 10 caracteres, mayúsculas, minúsculas, números y símbolos.
6. Ejecuta las migraciones y los datos iniciales:
   ```bash
   php artisan migrate --seed
   ```
7. Inicia el servidor local con los límites de carga requeridos para adjuntos:
   ```bash
   sh scripts/dev-server.sh
   ```
8. En otra terminal, inicia Vite para servir los recursos durante el desarrollo:
   ```bash
   npm run dev
   ```
9. En otra terminal, inicia el worker de notificaciones:
   ```bash
   sh scripts/queue-worker.sh
   ```
10. Abre `http://127.0.0.1:8000`.

> **Base de datos:** antes de ejecutar migraciones, confirma que `.env` apunta a la base de datos correcta. No ejecutes `migrate:fresh` ni `migrate:refresh` en una base con información que debas conservar.

## Cuenta inicial y credenciales de demostración

El seeder crea el administrador inicial con los valores `INITIAL_ADMIN_*` que proporciones; no existe una contraseña codificada por defecto. Para una instalación local desechable, puedes configurar credenciales de demostración propias, por ejemplo:

```dotenv
INITIAL_ADMIN_NAME=Admin
INITIAL_ADMIN_LAST_NAME=Demo
INITIAL_ADMIN_CEDULA=V-00000000
INITIAL_ADMIN_EMAIL=admin@local.test
INITIAL_ADMIN_PASSWORD=AdminDemo123!
```

Inicia sesión con ese correo y contraseña tras ejecutar `php artisan migrate --seed`. Estos valores son únicamente para un entorno local aislado: no los uses en un servidor compartido ni en producción. Para producción, establece una contraseña fuerte y exclusiva mediante el gestor de secretos antes del seed.

## Google OAuth

El acceso con Google es opcional y solo vincula cuentas que ya existen. Crea credenciales OAuth de tipo aplicación web en Google Cloud Console y registra como URI de redirección autorizada:

```text
https://tu-dominio.example/auth/google/callback
```

Configura en el entorno `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` y `GOOGLE_REDIRECT_URI` (esta última debe coincidir exactamente con la URL registrada). Para desarrollo local usa la URL real de `APP_URL`, por ejemplo `http://127.0.0.1:8000/auth/google/callback`. No subas secretos OAuth al repositorio.

## Correo electrónico

La aplicación utiliza correo para verificar direcciones y para los flujos de recuperación de contraseña y notificaciones. Configura un servidor SMTP válido en `.env` para entregar mensajes fuera del entorno local. No uses `MAIL_MAILER=log` como configuración de producción.

El servidor local usa `docs/php-cli/10-upload-limits.ini` para admitir imágenes y documentos de hasta 10 MB. Si ya tenías `php artisan serve` ejecutándose, detenlo y reinícialo con `sh scripts/dev-server.sh`; las opciones de PHP se leen al iniciar el proceso. Docker aplica límites equivalentes desde `docs/php.ini`.
La carpeta `docs/php-cli/` existe únicamente para esos ajustes del SAPI CLI; no modifica PHP-FPM ni Apache.

## Roles y autorización

Los roles se almacenan en `roles` y se asignan a los usuarios mediante la tabla pivote `user_roles`. Esta relación es la fuente única de autorización; no se debe mantener un rol duplicado en `users`.

## Pruebas y auditoría de dependencias

```bash
php artisan test
composer lint
composer analyse
composer audit
```

`composer lint` ejecuta Pint en modo de verificación sobre todo el proyecto. `composer analyse` ejecuta Larastan en nivel 5. Las pruebas deben ejecutarse en el entorno de testing configurado en `phpunit.xml`, no contra la base de datos de producción.

## Tareas programadas

Las tareas definidas en `routes/console.php` requieren que el planificador de Laravel se ejecute periódicamente. En servidores Linux configura el cron de Laravel (`php artisan schedule:run` cada minuto), o el mecanismo equivalente del proveedor de alojamiento.

## Colas y notificaciones

Las notificaciones por correo implementan `ShouldQueue` y se procesan con la cola `database`. Las tablas `jobs`, `job_batches` y `failed_jobs` se crean mediante migraciones. En desarrollo ejecuta `sh scripts/queue-worker.sh`; en producción mantén un worker supervisado (systemd, Supervisor o el servicio de contenedores) y reinícialo al desplegar con `php artisan queue:restart`. Revisa fallos con `php artisan queue:failed` y reintenta solo después de corregir su causa con `php artisan queue:retry all`.

## Docker

Configura primero `.env` con `APP_KEY`, `DB_PASSWORD` fuerte, credenciales de administrador inicial y SMTP. Luego:

```bash
docker compose build
docker compose up -d db app
docker compose exec app php artisan migrate --seed
docker compose up -d queue
```

La aplicación queda en `http://localhost:8000`. Compose levanta PostgreSQL, Apache/PHP y un worker de correo separado; los volúmenes `postgres-data`, `private-storage` y `public-storage` conservan base de datos y documentos. Protege y respalda también `.env`.

## Despliegue en producción

Consulta la [guía de despliegue en producción](./docs/production.md) para HTTPS, proxies de confianza, backups programados, rotación de logs, monitoreo y health checks.

1. Construye una imagen desde el `Dockerfile` y despliega detrás de un proxy HTTPS; configura `APP_URL` con el dominio canónico y `TRUSTED_PROXIES` solo con las IP/CIDR reales del proxy.
2. Gestiona las variables y secretos fuera del repositorio. Usa `APP_ENV=production`, `APP_DEBUG=false`, una clave única, PostgreSQL con TLS y credenciales separadas, SMTP real y cookies seguras.
3. Ejecuta `php artisan migrate --force` en una tarea de despliegue. En una instalación nueva, configura además los valores `INITIAL_ADMIN_*` y ejecuta `php artisan db:seed --force`. El seeder exige una contraseña segura y no asigna contraseñas predeterminadas; al repetirse conserva la contraseña existente.
4. Ejecuta el contenedor `queue` o un worker bajo un supervisor, y configura el scheduler de Laravel cada minuto.
5. Haz persistentes y respalda los archivos privados de `storage/app/private` y los archivos públicos de `storage/app/public`, además de PostgreSQL. Mantén acceso directo web únicamente a `public/`.
6. Antes de promover un release, ejecuta CI, revisa `composer audit` y verifica health check `/up`, envío de correo, worker y restauración de respaldos.

## Seguridad operativa

- Mantén `.env` fuera del control de versiones y no compartas sus secretos.
- En producción utiliza `APP_DEBUG=false`, HTTPS, cookies seguras, SMTP real y proxies de confianza explícitos.
- Protege los archivos privados y verifica periódicamente que los respaldos puedan restaurarse.