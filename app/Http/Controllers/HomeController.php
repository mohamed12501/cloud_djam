<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Department;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $recentAnnouncements = Announcement::query()
            ->with('department')
            ->published()
            ->latest('published_at')
            ->latest('id')
            ->limit(3)
            ->get();

        $departments = Department::query()
            ->orderBy('name')
            ->limit(6)
            ->get();

        return view('home', [
            'recentAnnouncements' => $recentAnnouncements,
            'departments' => $departments,
            'departmentCount' => Department::count(),
            'publishedAnnouncementCount' => Announcement::published()->count(),
        ]);
    }
}
