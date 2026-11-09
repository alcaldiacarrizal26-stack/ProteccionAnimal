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
   ```
3. Copia `.env.example` como `.env` y configura la conexión PostgreSQL, correo SMTP y demás variables del entorno.
4. Genera la clave de aplicación:
   ```bash
   php artisan key:generate
   ```
5. Ejecuta las migraciones y los datos iniciales:
   ```bash
   php artisan migrate --seed
   ```
6. Inicia el servidor local:
   ```bash
   php artisan serve
   ```
7. Abre `http://127.0.0.1:8000`.

> **Base de datos:** antes de ejecutar migraciones, confirma que `.env` apunta a la base de datos correcta. No ejecutes `migrate:fresh` ni `migrate:refresh` en una base con información que debas conservar.

## Correo electrónico

La aplicación utiliza correo para verificar direcciones y para los flujos de recuperación de contraseña y notificaciones. Configura un servidor SMTP válido en `.env` para entregar mensajes fuera del entorno local. No uses `MAIL_MAILER=log` como configuración de producción.

## Roles y autorización

Los roles se almacenan en `roles` y se asignan a los usuarios mediante la tabla pivote `user_roles`. Esta relación es la fuente única de autorización; no se debe mantener un rol duplicado en `users`.

## Pruebas y auditoría de dependencias

```bash
php artisan test
composer audit
```

Las pruebas deben ejecutarse en el entorno de testing configurado en `phpunit.xml`, no contra la base de datos de producción.

## Tareas programadas

Las tareas definidas en `routes/console.php` requieren que el planificador de Laravel se ejecute periódicamente. En servidores Linux configura el cron de Laravel (`php artisan schedule:run` cada minuto), o el mecanismo equivalente del proveedor de alojamiento.

## Seguridad operativa

- Mantén `.env` fuera del control de versiones y no compartas sus secretos.
- En producción utiliza `APP_DEBUG=false`, HTTPS, cookies seguras, SMTP real y proxies de confianza explícitos.
- Protege los archivos privados y verifica periódicamente que los respaldos puedan restaurarse.