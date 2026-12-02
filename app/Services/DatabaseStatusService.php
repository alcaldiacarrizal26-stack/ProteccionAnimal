<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class DatabaseStatusService
{
    /**
     * @return array{state: string, connection: string, message: string}
     */
    public function current(): array
    {
        try {
            DB::select('SELECT 1');
            $connection = config('database.default');
            $recentBackup = collect(Storage::disk('local')->files('PostgreSQL'))
                ->map(fn (string $file): int => Storage::disk('local')->lastModified($file))
                ->max();
            $state = (! $recentBackup || $recentBackup < now()->subDays(2)->timestamp)
                ? 'preventivo'
                : 'estable';

            return [
                'state' => $state,
                'connection' => $connection,
                'message' => $state === 'estable'
                    ? 'Conexión verificada y existe una copia reciente.'
                    : 'Conexión disponible; se recomienda crear o verificar una copia reciente.',
            ];
        } catch (Throwable $exception) {
            report($exception);

            return [
                'state' => 'peligro',
                'connection' => config('database.default'),
                'message' => 'No fue posible comprobar la conexión.',
            ];
        }
    }
}
