<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Models\Reports;

/** Admin: the overview (start page) and the platform reports. */
final class ReportController extends Controller
{
    public function overview(): void
    {
        $this->render('admin/overview', ['title' => 'Overview', 'counts' => (new Reports())->adminOverview()]);
    }

    public function index(): void
    {
        $this->render('admin/reports', ['title' => 'Reports', 'months' => (new Reports())->platformByMonth()]);
    }
}
