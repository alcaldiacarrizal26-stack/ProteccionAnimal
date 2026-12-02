# Guía de despliegue en producción

## Variables y secretos

- Usa `APP_ENV=production`, `APP_DEBUG=false`, una `APP_KEY` exclusiva y `APP_URL=https://<dominio-canonico>`.
- Guarda `.env`, credenciales de PostgreSQL, SMTP, Google OAuth y `SENTRY_LARAVEL_DSN` en el gestor de secretos del proveedor, no en la imagen ni en el repositorio.
- Configura `TRUSTED_PROXIES` con las direcciones CIDR exactas de los proxies que terminan TLS. No confíes en todos los proxies; habilitar encabezados reenviados desde cualquier origen permite falsificar host, IP o protocolo.
- Habilita HTTPS en el proxy y configura `SESSION_SECURE_COOKIE=true`. PostgreSQL debe usar TLS según el proveedor.
- Configura límites de carga de PHP en el SAPI de producción. `docs/php-cli/10-upload-limits.ini` solo aplica a `php artisan serve`; Docker toma sus límites de `docs/php.ini`.

## Publicación

1. Construye y etiqueta una imagen inmutable; conserva la imagen anterior para rollback.
2. Ejecuta las migraciones de forma controlada: `php artisan migrate --force`.
3. En instalaciones nuevas, configura `INITIAL_ADMIN_*` en el gestor de secretos antes de `php artisan db:seed --force`.
4. Antes de recibir tráfico, ejecuta `php artisan optimize` y verifica permisos de escritura en `storage` y `bootstrap/cache`.
5. Expón solo el directorio `public/`; protege `storage/app/private`, los backups y `.env`.
6. Después de desplegar código, ejecuta `php artisan queue:restart` y espera a que el worker supervisado consuma el reinicio.

## HTTPS y proxies

El proxy debe reenviar `Host`, `X-Forwarded-For` y `X-Forwarded-Proto`. Incluye su IP/CIDR en `TRUSTED_PROXIES`; no uses `*`. Comprueba que `APP_URL` usa el mismo dominio canónico HTTPS y que Google OAuth tiene registrada la URL de callback exacta.

## Colas y planificador

Mantén `queue:work` bajo Supervisor, systemd o un servicio de contenedores con reinicio automático. Supervisa `php artisan queue:failed` y define alertas para crecimiento de la cola y fallos repetidos.

El backup PostgreSQL se programa a las 02:00 en `routes/console.php`. Instala un cron del sistema que ejecute Laravel cada minuto:

```cron
* * * * * cd /var/www/proteccion-animal && php artisan schedule:run >> /dev/null 2>&1
```

La carpeta `storage/app/private/PostgreSQL` contiene respaldos. Inclúyela en el respaldo externo cifrado y define una política de retención acorde con la normativa local; prueba periódicamente la restauración en un entorno aislado.

## Logs y errores

Usa `LOG_CHANNEL=daily` para archivos rotativos (14 días por defecto en `config/logging.php`) o `stderr` si el proveedor recopila logs de contenedor. Configura límites de almacenamiento/retención del proveedor y alerta ante errores críticos. El adaptador Sentry se activa al definir `SENTRY_LARAVEL_DSN`; configura allí el entorno y la tasa de muestreo de trazas apropiados. No registres contraseñas, tokens ni contenido privado de reportes.

## Health checks y verificación

- `/up` comprueba que Laravel responde.
- `/health/ready` comprueba conectividad con la base de datos y devuelve `503` si no está disponible. Configúralo como readiness check, no como liveness check del contenedor.
- Supervisa además el worker, la entrega SMTP, el espacio disponible para respaldos y errores de Sentry.
- Antes de promover un release, ejecuta pruebas, Pint, Larastan y `composer audit`; verifica login, confirmación de correo, subida de archivos y una restauración de backup.
