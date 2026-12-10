<?php

namespace App\Http\Controllers;

use App\Enums\ReportStatus;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = request()->user();
        $reports = $user->reports()->latest()->limit(5)->get();

        $counts = [
            'total' => $user->reports()->count(),
            'this_month' => $user->reports()->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count(),
            'in_progress' => $user->reports()->whereIn('status', ReportStatus::openValues())->count(),
            'resolved' => $user->reports()->where('status', ReportStatus::Resolved->value)->count(),
            'cancelled_by_user' => $user->reports()
                ->where('status', ReportStatus::Cancelled->value)
                ->where('cancelled_by_resident', true)
                ->count(),
        ];

        return view('dashboard', compact('reports', 'counts'));
    }
}
