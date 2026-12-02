<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminAuditLogger;
use App\Services\DatabaseStatusService;
use App\Services\PostgresBackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;

class DatabaseController extends Controller
{
    public function index(DatabaseStatusService $databaseStatus): View
    {
        $backups = collect(Storage::disk('local')->files('PostgreSQL'))
            ->filter(fn (string $file): bool => str_ends_with(strtolower($file), '.dump'))
            ->sortDesc()
            ->take(20)
            ->values();

        return view('admin.database', [
            'db' => $databaseStatus->current(),
            'backups' => $backups,
        ]);
    }

    public function download(
        string $filename,
        Request $request,
        AdminAuditLogger $auditLogger,
    ) {
        abort_unless(
            $filename === basename($filename)
                && preg_match('/^proteccion-animal-[0-9]{8}-[0-9]{6}-[a-f0-9]+\.dump$/i', $filename),
            404,
        );
        $path = 'PostgreSQL/'.$filename;
        abort_unless(Storage::disk('local')->exists($path), 404);
        $auditLogger->record($request, 'copia_seguridad_descargada', $filename);

        return Storage::disk('local')->download($path, $filename, ['Content-Type' => 'application/octet-stream']);
    }

    public function backup(
        PostgresBackupService $backups,
        Request $request,
        AdminAuditLogger $auditLogger,
    ): RedirectResponse {
        try {
            $path = $backups->create();
        } catch (RuntimeException $exception) {
            report($exception);

            return back()->withErrors(['backup' => $exception->getMessage()]);
        }
        $auditLogger->record($request, 'copia_seguridad_creada', $path);

        return back()->with('status', 'Copia PostgreSQL creada en /'.$path);
    }
}
