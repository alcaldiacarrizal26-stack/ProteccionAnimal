<?php
namespace App\Console\Commands;
use App\Models\CaseReport;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;
class PrivatizeReportEvidence extends Command
{
    protected $signature = 'security:privatize-report-evidence {--force : Run without confirmation}';
    protected $description = 'Mueve evidencias de reportes desde el disco público al almacenamiento privado.';
    public function handle(): int
    {
        if (!$this->option('force') && !$this->confirm('Se moverán evidencias existentes y se actualizarán sus rutas en la base de datos. ¿Continuar?')) {
            $this->warn('Operación cancelada.'); return self::SUCCESS;
        }
        $moved = 0; $skipped = 0; $failed = 0;
        CaseReport::query()->orderBy('id')->chunkById(100, function ($reports) use (&$moved, &$skipped, &$failed): void {
            foreach ($reports as $report) {
                $paths = $report->evidencias ?? [];
                if (!is_array($paths) || $paths === []) continue;
                $updated = $paths; $changed = false;
                foreach ($paths as $i => $path) {
                    if (!is_string($path) || !preg_match('#^reportes/[0-9]+/[A-Za-z0-9-]+\.jpg$#', $path)) { $skipped++; continue; }
                    if (Storage::disk('local')->exists($path)) continue;
                    if (!Storage::disk('public')->exists($path)) { $skipped++; continue; }
                    try {
                        $source = Storage::disk('public')->path($path); $destination = Storage::disk('local')->path($path);
                        if (!is_dir(dirname($destination))) mkdir(dirname($destination), 0750, true);
                        if (!copy($source, $destination)) throw new \RuntimeException('No se pudo copiar el archivo.');
                        if (!Storage::disk('local')->exists($path)) throw new \RuntimeException('No se encontró la copia privada.');
                        if (!Storage::disk('public')->delete($path)) { $this->error('No se pudo borrar la copia pública: '.$path); $failed++; }
                        else $moved++;
                        $updated[$i] = $path; $changed = true;
                    } catch (Throwable $e) { $this->error('Error en reporte #'.$report->id.': '.$e->getMessage()); $failed++; }
                }
                if ($changed) DB::transaction(fn () => $report->forceFill(['evidencias' => $updated])->save());
            }
        });
        $this->info("Evidencias movidas: {$moved}. Omitidas: {$skipped}. Errores: {$failed}.");
        if ($failed > 0) $this->warn('Revisa los errores y elimina manualmente cualquier copia pública restante.');
        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
