<?php

namespace App\Http\Controllers;

use App\Services\BackupService;

class BackupController extends Controller
{
    public function download(string $file, BackupService $backups)
    {
        return response()->download($backups->path($file));
    }
}
