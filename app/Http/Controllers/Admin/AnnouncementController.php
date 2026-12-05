<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Department;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(): View
    {
        $announcements = Announcement::query()
            ->with('department')
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('admin.announcements.index', [
            'announcements' => $announcements,
        ]);
    }

    public function create(): View
    {
        return view('admin.announcements.create', [
            'departments' => Department::orderBy('name')->get(),
            'statuses' => $this->statuses(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateAnnouncement($request);

        Announcement::create($validated);

        return redirect()
            ->route('admin.announcements.index')
            ->with('status', 'Announcement created successfully.');
    }

    public function edit(Announcement $announcement): View
    {
        return view('admin.announcements.edit', [
            'announcement' => $announcement,
            'departments' => Department::orderBy('name')->get(),
            'statuses' => $this->statuses(),
        ]);
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        $validated = $this->validateAnnouncement($request, $announcement);

        $announcement->update($validated);

        return redirect()
            ->route('admin.announcements.index')
            ->with('status', 'Announcement updated successfully.');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $announcement->delete();

        return redirect()
            ->route('admin.announcements.index')
            ->with('status', 'Announcement deleted successfully.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateAnnouncement(Request $request, ?Announcement $announcement = null): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            // MySQL TEXT holds 65,535 bytes; 15,000 characters is safe even for 4-byte UTF-8.
            'content' => ['required', 'string', 'max:15000'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'status' => ['required', 'string', Rule::in(array_keys($this->statuses()))],
            // published_at is a MySQL TIMESTAMP column, which cannot store dates after 2038-01-19.
            'published_at' => ['nullable', 'date', 'after_or_equal:2000-01-01', 'before:2038-01-01'],
        ]);

        $validated['slug'] = $this->makeUniqueSlug($validated['title'], $announcement?->id);
        $validated['department_id'] = ($validated['department_id'] ?? null) ?: null;
        $validated['published_at'] = $this->resolvePublishedAt($validated['status'], $validated['published_at'] ?? null);

        return $validated;
    }

    private function makeUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        // Leave room for a "-N" suffix inside the 255-character slug column.
        $baseSlug = Str::limit(Str::slug($title), 200, '');
        $slug = $baseSlug !== '' ? $baseSlug : 'announcement';
        $original = $slug;
        $suffix = 2;

        while (
            Announcement::query()
                ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = $original.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    private function resolvePublishedAt(string $status, mixed $publishedAt): ?Carbon
    {
        if ($publishedAt) {
            return Carbon::parse((string) $publishedAt);
        }

        return $status === Announcement::STATUS_PUBLISHED ? now() : null;
    }

    /**
     * @return array<string, string>
     */
    private function statuses(): array
    {
        return [
            Announcement::STATUS_DRAFT => 'Draft',
            Announcement::STATUS_PUBLISHED => 'Published',
        ];
    }
}
