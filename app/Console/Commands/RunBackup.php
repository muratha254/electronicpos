<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\DatabaseBackupService;
use Illuminate\Support\Facades\Log;

class RunBackup extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:run-backup';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Run database backup (scheduled every 3 hours)';

    protected DatabaseBackupService $backupService;

    public function __construct(DatabaseBackupService $backupService)
    {
        parent::__construct();
        $this->backupService = $backupService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        try {
            $result = $this->backupService->createBackup('auto');
            $this->info('Backup created: ' . $result['filename']);
            Log::info('[Backup] Auto backup created', ['file' => $result['filename']]);
            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error('Backup failed: ' . $e->getMessage());
            Log::error('[Backup] Auto backup failed', ['error' => $e->getMessage()]);
            return Command::FAILURE;
        }
    }
}










