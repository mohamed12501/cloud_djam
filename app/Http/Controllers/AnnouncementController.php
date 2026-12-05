<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(): View
    {
        $announcements = Announcement::query()
            ->with('department')
            ->published()
            ->latest('published_at')
            ->latest('id')
            ->paginate(9)
            ->withQueryString();

        return view('announcements.index', [
            'announcements' => $announcements,
        ]);
    }

    public function show(Announcement $announcement): View
    {
        abort_unless($announcement->isPublished(), 404);

        $announcement->load('department');

        return view('announcements.show', [
            'announcement' => $announcement,
        ]);
    }
}
