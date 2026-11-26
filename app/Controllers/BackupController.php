<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Services\AuditService;
use App\Services\BackupService;

final class BackupController extends Controller
{
    public function index(Request $r): Response
    {
        return $this->view('backups/index', ['title' => 'Database Backups', 'backups' => (new BackupService())->list()]);
    }

    public function store(Request $r): Response
    {
        try {
            $name = (new BackupService())->create(Auth::id());
            $this->flash('success', 'Backup created: ' . $name);
        } catch (\Throwable $e) {
            \App\Core\Logger::error('Backup failed: ' . $e->getMessage());
            $this->flash('danger', 'Backup failed. See storage/logs for details.');
        }
        return $this->redirect('/backups');
    }

    public function download(Request $r): Response
    {
        $name = $r->str('name');
        $path = (new BackupService())->path($name) ?? throw new HttpException(404);
        AuditService::log('backup.download', 'backup', null, 'Backup downloaded: ' . $name);
        return Response::file($path, $name, 'application/gzip');
    }

    public function destroy(Request $r): Response
    {
        $ok = (new BackupService())->delete($r->str('name'), Auth::id());
        $this->flash($ok ? 'success' : 'danger', $ok ? 'Backup deleted.' : 'Backup not found.');
        return $this->redirect('/backups');
    }
}
