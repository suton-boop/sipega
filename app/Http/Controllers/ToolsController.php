<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\GoogleDriveService;
use Illuminate\Http\Request;

class ToolsController extends Controller
{
    /**
     * Halaman Drive Pegawai (Tools Digital)
     */
    public function drivePegawai(GoogleDriveService $driveService)
    {
        $user = auth()->user();
        $driveConfigured = $driveService->isConfigured();
        $masterFolder = Setting::get('google_drive_master_folder', '');
        $authMode = $driveService->getAuthMode();

        return view('tools.drive_pegawai', compact('user', 'driveConfigured', 'masterFolder', 'authMode'));
    }
}
