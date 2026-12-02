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

El backup PostgreSQL se programa a las 02:00 en `routes/console.php`. Configura un bucket privado con cifrado y acceso restringido, y define `BACKUP_OFFSITE_DISK=s3`, `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION` y `AWS_BUCKET` en el gestor de secretos. El rol de la aplicación debe poder escribir y leer objetos solo en el prefijo de respaldos. En producción, el comando falla si no está configurado el almacenamiento externo o si la copia remota no se confirma; la copia local se conserva si falla la transferencia.

Activa versionado y una política de ciclo de vida/retención del bucket según la normativa aplicable. No habilites acceso público. El adaptador permite configurar endpoint compatible con S3 mediante `AWS_ENDPOINT` y `AWS_USE_PATH_STYLE_ENDPOINT`.

Instala un cron del sistema que ejecute Laravel cada minuto:

```cron
* * * * * cd /var/www/proteccion-animal && php artisan schedule:run >> /dev/null 2>&1
```

La carpeta `storage/app/private/PostgreSQL` contiene la copia local. Descarga una copia externa con `aws s3 cp s3://<bucket>/PostgreSQL/<archivo.dump> <archivo.dump>`, y para probar la restauración crea una base de datos aislada y usa `pg_restore --exit-on-error --no-owner --no-privileges --dbname=<base_de_prueba> <archivo.dump>`; confirma que existen las tablas esperadas antes de considerar válida la copia. CI ejecuta este ciclo contra un servicio PostgreSQL efímero en cada cambio. Repite la prueba con respaldos de producción, en un entorno no productivo, al menos trimestralmente; nunca restaures sobre la base activa durante una prueba.

## Logs y errores

Usa `LOG_CHANNEL=daily` para archivos rotativos (14 días por defecto en `config/logging.php`) o `stderr` si el proveedor recopila logs de contenedor. Configura límites de almacenamiento/retención del proveedor y alerta ante errores críticos. El adaptador Sentry se activa al definir `SENTRY_LARAVEL_DSN`; usa `APP_ENV=production` y establece una tasa de muestreo de trazas apropiada mediante `SENTRY_TRACES_SAMPLE_RATE`. En el proyecto Sentry, crea una regla de alertas para nuevos errores y otra para aumentos de eventos/frecuencia; envíalas al canal de guardia (correo o integración del equipo) y filtra por entorno `production`. Verifica la entrega con un evento de prueba desde el proyecto antes del despliegue. No registres contraseñas, tokens ni contenido privado de reportes.

Configura un monitor HTTP externo (por ejemplo, Better Stack o UptimeRobot) desde una cuenta operativa del equipo: método `GET`, URL `https://<dominio>/health/ready`, intervalo de 1 minuto y alerta por timeout o cualquier estado distinto de `200`. Envía las alertas a un canal atendido y verifica el monitor usando una ventana de mantenimiento o una URL de prueba; no uses `/up` como comprobación de preparación porque no valida PostgreSQL.

## Health checks y verificación

- `/up` comprueba que Laravel responde.
- `/health/ready` comprueba conectividad con la base de datos y devuelve `503` si no está disponible. Configúralo como readiness check, no como liveness check del contenedor.
- Supervisa además el worker, la entrega SMTP, el espacio local de respaldos, la última escritura al bucket y errores de Sentry.
- Antes de promover un release, ejecuta pruebas SQLite y PostgreSQL, Pint, Larastan nivel 5, `composer audit` y `npm audit`; verifica login, confirmación de correo, subida de archivos y una restauración de backup.
