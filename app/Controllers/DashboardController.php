<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Services\DashboardService;

final class DashboardController extends Controller
{
    public function index(Request $r): Response
    {
        $svc = new DashboardService();
        $canDash = Auth::can('dashboard.view');
        return $this->view('dashboard/index', [
            'title'    => 'Dashboard',
            'stats'    => $canDash ? $svc->stats() : [],
            'series'   => $canDash ? $svc->monthlySeries() : null,
            'patients' => Auth::can('patients.view') ? $svc->recentPatients() : [],
            'reports'  => Auth::can('reports.view') ? $svc->recentReports() : [],
            'activity' => Auth::can('audit.view') ? $svc->recentActivity() : [],
        ]);
    }
}
