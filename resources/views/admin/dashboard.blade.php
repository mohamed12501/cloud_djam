@extends('layouts.admin')

@section('title', 'Dashboard - DJAM Admin')

@section('content')
    <div class="mb-8">
        <p class="text-sm font-semibold uppercase tracking-wider text-blue-600">Overview</p>
        <h1 class="mt-2 text-3xl font-semibold tracking-tight text-navy-900">Dashboard</h1>
        <p class="mt-2 text-sm text-slate-600">Manage university announcements and departments. All figures are counted live from the database.</p>
    </div>

    <div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <p class="text-sm text-slate-500">Total Departments</p>
            <p class="mt-2 text-3xl font-semibold text-navy-900">{{ $totalDepartments }}</p>
            <a href="{{ route('admin.departments.index') }}" class="mt-1 inline-block text-xs font-medium text-blue-600 hover:text-navy-900">Manage departments &rarr;</a>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <p class="text-sm text-slate-500">Total Announcements</p>
            <p class="mt-2 text-3xl font-semibold text-navy-900">{{ $totalAnnouncements }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <p class="text-sm text-slate-500">Published</p>
            <p class="mt-2 text-3xl font-semibold text-emerald-700">{{ $publishedAnnouncements }}</p>
            <p class="mt-1 text-xs text-slate-500">Visible on the public website{{ $scheduledAnnouncements > 0 ? ' · '.$scheduledAnnouncements.' scheduled' : '' }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <p class="text-sm text-slate-500">Drafts</p>
            <p class="mt-2 text-3xl font-semibold text-amber-700">{{ $draftAnnouncements }}</p>
        </div>
    </div>

    <div class="mt-8 rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center justify-between gap-4 border-b border-slate-200 px-6 py-4">
            <div>
                <h2 class="text-lg font-semibold text-navy-900">Recent Announcements</h2>
                <p class="text-sm text-slate-500">Latest created or updated announcements.</p>
            </div>
            <a href="{{ route('admin.announcements.create') }}" class="rounded-xl bg-navy-900 px-4 py-2 text-sm font-semibold text-white hover:bg-navy-800">New Announcement</a>
        </div>
        <div class="relative overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-slate-600">
                    <tr>
                        <th class="px-6 py-3 font-medium">Title</th>
                        <th class="px-6 py-3 font-medium">Department</th>
                        <th class="px-6 py-3 font-medium">Status</th>
                        <th class="px-6 py-3 font-medium">Updated</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse ($recentAnnouncements as $announcement)
                        <tr>
                            <td class="px-6 py-4 font-medium text-navy-900">{{ $announcement->title }}</td>
                            <td class="px-6 py-4 text-slate-600">{{ $announcement->department?->name ?? 'General' }}</td>
                            <td class="px-6 py-4">
                                @include('admin.announcements._status')
                            </td>
                            <td class="px-6 py-4 text-slate-600">{{ $announcement->updated_at?->format('M j, Y') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-10 text-center text-slate-500">No announcements have been created yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
