<?php
namespace App\Console\Commands;
use App\Services\PostgresBackupService;
use Illuminate\Console\Command;
use RuntimeException;

class BackupDatabase extends Command
{
	protected $signature = 'database:backup';
	protected $description = 'Crea una copia PostgreSQL privada en storage/app/private/PostgreSQL';

	public function handle(PostgresBackupService $backups): int
	{
		try {
			$path = $backups->create();
		} catch (RuntimeException $exception) {
			$this->error($exception->getMessage());

			return self::FAILURE;
		}

		$this->info('Copia PostgreSQL creada: '.$path);

		return self::SUCCESS;
	}
}
