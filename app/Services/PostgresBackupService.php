<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

class PostgresBackupService
{
    public function create(): string
    {
        if (config('database.default') !== 'pgsql') {
            throw new RuntimeException('Las copias de seguridad de esta aplicación requieren PostgreSQL.');
        }

        $connection = DB::connection('pgsql')->getConfig();
        $binary = $this->resolvePgDumpBinary((string) config('database.backup.pg_dump_binary', 'pg_dump'));
        $host = trim((string) ($connection['host'] ?? ''));
        $port = (string) ($connection['port'] ?? '5432');
        $database = (string) ($connection['database'] ?? '');
        $username = (string) ($connection['username'] ?? '');

        if ($host === '' || $database === '' || $username === '') {
            throw new RuntimeException('Falta DB_HOST, DB_DATABASE o DB_USERNAME en la configuración de Laravel.');
        }

        $storage = Storage::disk('local');
        $directory = 'PostgreSQL';
        $storage->makeDirectory($directory);
        $destination = $storage->path($directory);
        if (! is_dir($destination) && ! @mkdir($destination, 0775, true) && ! is_dir($destination)) {
            throw new RuntimeException('No se pudo crear el directorio privado de copias: '.$destination);
        }

        $path = $directory.'/proteccion-animal-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(3)).'.dump';
        $fullPath = $storage->path($path);

        // Preserve the Windows process environment (SYSTEMROOT, TEMP, PATH, etc.)
        // so pg_dump can use Winsock and the system DNS resolver reliably.
        $environment = array_merge(getenv(), [
            'PGHOST' => $host,
            'PGPORT' => $port,
            'PGUSER' => $username,
            'PGSSLMODE' => (string) ($connection['sslmode'] ?? 'require'),
        ]);

        $libraryPath = config('database.backup.pg_dump_library_path');
        if (is_string($libraryPath) && $libraryPath !== '' && PHP_OS_FAMILY !== 'Windows') {
            $environment['LD_LIBRARY_PATH'] = $libraryPath;
        }
        if (array_key_exists('password', $connection) && $connection['password'] !== null && $connection['password'] !== '') {
            $environment['PGPASSWORD'] = (string) $connection['password'];
        }

        $command = [
            $binary,
            '--format=custom',
            '--no-owner',
            '--no-privileges',
            '--no-password',
            '--host='.$host,
            '--port='.$port,
            '--username='.$username,
            '--dbname='.$database,
            '--file='.$fullPath,
        ];

        try {
            // DNS failures can be transient on Windows; make one short retry for that case.
            $attempts = 0;
            while (true) {
                $attempts++;
                $process = new Process($command, base_path(), $environment, null, 600);
                $process->run();
                if ($process->isSuccessful()) {
                    break;
                }

                $detail = trim($process->getErrorOutput());
                $message = strtolower($detail.' '.$process->getOutput());
                $dnsFailure = str_contains($message, 'could not translate host name')
                    || str_contains($message, 'name resolution')
                    || str_contains($message, 'no se pudo traducir el nombre')
                    || str_contains($message, 'fallo en la resolución de nombres')
                    || str_contains($message, 'failure in name resolution');

                if (! $dnsFailure || $attempts >= 2) {
                    throw new RuntimeException($detail !== '' ? $detail : $process->getOutput());
                }
                usleep(500000);
            }

            if (! $storage->exists($path) || $storage->size($path) === 0) {
                throw new RuntimeException('pg_dump terminó sin generar un archivo de copia válido.');
            }
        } catch (\Throwable $exception) {
            $storage->delete($path);
            $detail = trim(isset($process) ? $process->getErrorOutput() : '');
            $message = $detail !== '' ? $detail : $exception->getMessage();

            if (str_contains(strtolower($message), 'fe_sendauth: no password supplied')
                || str_contains(strtolower($message), 'password authentication failed')) {
                throw new RuntimeException('pg_dump no pudo autenticarse con Neon. Comprueba DB_USERNAME y DB_PASSWORD en .env; no compartas esos valores.', 0, $exception);
            }
            if (str_contains(strtolower($message), 'could not translate host name')
                || str_contains(strtolower($message), 'name resolution')
                || str_contains(strtolower($message), 'no se pudo traducir el nombre')) {
                throw new RuntimeException('Windows no pudo resolver el host de Neon desde el proceso de pg_dump. Verifica DB_HOST en .env y vuelve a probar; la operación se reintentó una vez. Detalle: '.$message, 0, $exception);
            }
            if (str_contains(strtolower($exception->getMessage()), 'executable not found')
                || str_contains(strtolower($exception->getMessage()), 'no se encontró pg_dump')) {
                throw new RuntimeException('No se encontró pg_dump. Define PG_DUMP_BINARY en .env, por ejemplo PG_DUMP_BINARY="C:/Program Files/PostgreSQL/18/bin/pg_dump.exe".', 0, $exception);
            }

            throw new RuntimeException('pg_dump no pudo crear la copia: '.$message, 0, $exception);
        }

        $this->uploadOffsiteCopy($fullPath, $path);

        return $path;
    }

    private function uploadOffsiteCopy(string $fullPath, string $path): void
    {
        $disk = config('database.backup.offsite_disk');
        if (! is_string($disk) || trim($disk) === '') {
            if (app()->environment('production')) {
                throw new RuntimeException('Configura BACKUP_OFFSITE_DISK para guardar copias fuera del servidor.');
            }

            return;
        }
        if ($disk === 'local') {
            throw new RuntimeException('BACKUP_OFFSITE_DISK no puede apuntar al disco local.');
        }

        $stream = fopen($fullPath, 'rb');
        if ($stream === false) {
            throw new RuntimeException('No se pudo leer el respaldo local para copiarlo fuera del servidor.');
        }

        try {
            if (! Storage::disk($disk)->put($path, $stream)) {
                throw new RuntimeException('El almacenamiento externo no confirmó la escritura del respaldo.');
            }
        } catch (\Throwable $exception) {
            report($exception);
            throw new RuntimeException('No se pudo guardar el respaldo en el almacenamiento externo configurado.', 0, $exception);
        } finally {
            fclose($stream);
        }
    }

    private function resolvePgDumpBinary(string $configured): string
    {
        $configured = trim($configured, " \t\n\r\0\x0B\"");
        if ($configured !== '' && (is_file($configured) || str_contains($configured, DIRECTORY_SEPARATOR) || str_contains($configured, '/'))) {
            if (is_file($configured)) {
                return $configured;
            }
            throw new RuntimeException('La ruta configurada para pg_dump no existe: '.$configured.'. Corrige PG_DUMP_BINARY en .env.');
        }

        $finder = new ExecutableFinder;
        $found = $finder->find($configured !== '' ? $configured : 'pg_dump');
        if ($found) {
            return $found;
        }

        if (PHP_OS_FAMILY === 'Windows') {
            $pathEntries = explode(PATH_SEPARATOR, (string) getenv('PATH'));
            foreach ($pathEntries as $entry) {
                $entry = trim($entry, ' \\t\\"');
                if ($entry === '') {
                    continue;
                }
                foreach (['pg_dump.exe', 'pg_dump'] as $name) {
                    $candidate = rtrim($entry, '\\/').DIRECTORY_SEPARATOR.$name;
                    if (is_file($candidate)) {
                        return $candidate;
                    }
                }
            }
            foreach (['18', '17', '16', '15', '14', '13', '12'] as $version) {
                foreach ([getenv('ProgramFiles'), getenv('ProgramFiles(x86)')] as $programFiles) {
                    if (! $programFiles) {
                        continue;
                    }
                    $candidate = rtrim($programFiles, '\\/').DIRECTORY_SEPARATOR.'PostgreSQL'.DIRECTORY_SEPARATOR.$version.DIRECTORY_SEPARATOR.'bin'.DIRECTORY_SEPARATOR.'pg_dump.exe';
                    if (is_file($candidate)) {
                        return $candidate;
                    }
                }
            }
        }

        throw new RuntimeException('No se encontró pg_dump. Instala las herramientas de línea de comandos de PostgreSQL y configura PG_DUMP_BINARY en .env con la ruta al ejecutable.');
    }
}
