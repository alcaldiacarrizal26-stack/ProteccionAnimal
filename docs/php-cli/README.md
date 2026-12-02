# Configuración PHP para Artisan Serve

`10-upload-limits.ini` contiene los límites de carga usados únicamente por el servidor de desarrollo `php artisan serve`. El script `scripts/dev-server.sh` agrega esta carpeta a `PHP_INI_SCAN_DIR` antes de iniciar el servidor.

Esta configuración no afecta PHP-FPM, Apache ni Docker. Para esos entornos configura el `php.ini` del runtime correspondiente; la imagen Docker usa `docs/php.ini`. Los valores de PHP deben permitir el tamaño máximo validado por la aplicación y `post_max_size` debe ser mayor que `upload_max_filesize`.
