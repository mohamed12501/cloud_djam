<?php

namespace App\Http\Controllers;

use App\Models\Department;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function index(): View
    {
        $departments = Department::query()
            ->withCount(['announcements' => fn ($query) => $query->published()])
            ->orderBy('name')
            ->get();

        return view('departments.index', [
            'departments' => $departments,
        ]);
    }

    public function show(Department $department): View
    {
        $announcements = $department->announcements()
            ->published()
            ->latest('published_at')
            ->latest('id')
            ->paginate(9)
            ->withQueryString();

        return view('departments.show', [
            'department' => $department,
            'announcements' => $announcements,
        ]);
    }
}
