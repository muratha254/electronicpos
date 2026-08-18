<?php

namespace App\Http\Controllers;

use App\Services\DatabaseBackupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BackupController extends Controller
{
    protected DatabaseBackupService $backupService;

    public function __construct(DatabaseBackupService $backupService)
    {
        $this->backupService = $backupService;
    }

    public function index()
    {
        $backups = $this->backupService->listBackups();
        return view('backup.index', compact('backups'));
    }

    public function run(Request $request)
    {
        try {
            $result = $this->backupService->createBackup('manual');
            return response()->download($result['path'], $result['filename']);
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function download($filename)
    {
        $path = "backups/{$filename}";
        if (!Storage::disk('local')->exists($path)) {
            return back()->withErrors(['error' => 'Backup file not found.']);
        }

        return response()->download(Storage::disk('local')->path($path), $filename);
    }
}










