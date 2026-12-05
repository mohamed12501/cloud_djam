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
}
