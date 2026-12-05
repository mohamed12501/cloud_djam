<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function index(): View
    {
        $departments = Department::query()
            ->withCount([
                'announcements',
                'announcements as published_announcements_count' => fn ($query) => $query->published(),
            ])
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.departments.index', [
            'departments' => $departments,
        ]);
    }

    public function create(): View
    {
        return view('admin.departments.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateDepartment($request);

        Department::create($validated);

        return redirect()
            ->route('admin.departments.index')
            ->with('status', 'Department created successfully.');
    }

    public function edit(Department $department): View
    {
        return view('admin.departments.edit', [
            'department' => $department,
        ]);
    }

    public function update(Request $request, Department $department): RedirectResponse
    {
        $validated = $this->validateDepartment($request, $department);

        $department->update($validated);

        return redirect()
            ->route('admin.departments.index')
            ->with('status', 'Department updated successfully.');
    }

    public function destroy(Department $department): RedirectResponse
    {
        // Announcements must be moved or deleted first, so nothing is silently re-labelled "General".
        $count = $department->announcements()->count();

        if ($count > 0) {
            return redirect()
                ->route('admin.departments.index')
                ->with('error', sprintf(
                    'Cannot delete "%s": it still has %d %s. Reassign or delete them first.',
                    $department->name,
                    $count,
                    Str::plural('announcement', $count),
                ));
        }

        $department->delete();

        return redirect()
            ->route('admin.departments.index')
            ->with('status', 'Department deleted successfully.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateDepartment(Request $request, ?Department $department = null): array
    {
        $request->merge([
            'name' => is_string($request->input('name')) ? Str::squish($request->input('name')) : $request->input('name'),
        ]);

        $validated = $request->validate([
            'name' => [
                'required', 'string', 'min:2', 'max:255',
                // Case-insensitive on every database (MySQL collations ignore case, PostgreSQL does not).
                function (string $attribute, mixed $value, \Closure $fail) use ($department) {
                    if (! is_string($value)) {
                        return; // reported by the "string" rule
                    }

                    $exists = Department::query()
                        ->whereRaw('LOWER(name) = ?', [mb_strtolower($value)])
                        ->when($department, fn ($query) => $query->whereKeyNot($department->id))
                        ->exists();

                    if ($exists) {
                        $fail('A department with this name already exists.');
                    }
                },
            ],
            // departments.description is a TEXT column (65,535 bytes); 5,000 characters is safe for UTF-8.
            'description' => ['required', 'string', 'max:5000'],
        ]);

        $validated['slug'] = $this->makeUniqueSlug($validated['name'], $department?->id);

        return $validated;
    }

    private function makeUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::limit(Str::slug($name), 200, '') ?: 'department';
        $slug = $base;
        $suffix = 2;

        while (
            Department::query()
                ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
