<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Department;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'totalDepartments' => Department::count(),
            'totalAnnouncements' => Announcement::count(),
            // "Published" = publicly visible now (same scope as the public website).
            'publishedAnnouncements' => Announcement::published()->count(),
            'scheduledAnnouncements' => Announcement::scheduled()->count(),
            'draftAnnouncements' => Announcement::draft()->count(),
            'recentAnnouncements' => Announcement::query()
                ->with('department')
                ->latest('updated_at')
                ->limit(5)
                ->get(),
        ]);
    }
}
