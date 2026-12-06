<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Documents;
use App\Models\Reports;

/** Customer activity (Module 2): frequent services, recent files, transaction history (R1-R3). */
final class ActivityController extends Controller
{
    public function index(): void
    {
        $reports = new Reports();
        $this->render('activity/index', [
            'title'        => 'Activity',
            'frequent'     => $reports->frequentServices(Auth::id()),
            'transactions' => $reports->transactions(Auth::id()),
            'months'       => $reports->monthlyTotals(Auth::id()),
            'recentFiles'  => (new Documents())->forOwner(Auth::id(), 5),
        ]);
    }
}
