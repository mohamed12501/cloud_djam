@extends('layouts.admin')

@section('title', 'Announcements - DJAM Admin')

@section('content')
    <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm font-semibold uppercase tracking-wider text-blue-600">Management</p>
            <h1 class="mt-2 text-3xl font-semibold tracking-tight text-navy-900">Announcements</h1>
            <p class="mt-2 text-sm text-slate-600">Create, edit, publish, and remove university announcements.</p>
        </div>
        <a href="{{ route('admin.announcements.create') }}" class="inline-flex rounded-xl bg-navy-900 px-4 py-3 text-sm font-semibold text-white hover:bg-navy-800">Create Announcement</a>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="relative overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-slate-600">
                    <tr>
                        <th class="px-4 py-3 sm:px-6 font-medium">Title</th>
                        <th class="hidden px-4 py-3 sm:px-6 font-medium md:table-cell">Department</th>
                        <th class="px-4 py-3 sm:px-6 font-medium">Status</th>
                        <th class="hidden px-4 py-3 sm:px-6 font-medium lg:table-cell">Published</th>
                        <th class="px-4 py-3 sm:px-6 font-medium text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse ($announcements as $announcement)
                        <tr>
                            <td class="px-4 py-4 sm:px-6">
                                <div class="font-medium text-navy-900">{{ $announcement->title }}</div>
                                <div class="mt-1 hidden text-xs text-slate-500 sm:block">/{{ $announcement->slug }}</div>
                                <div class="mt-1 text-xs text-slate-500 md:hidden">{{ $announcement->department?->name ?? 'General' }}</div>
                            </td>
                            <td class="hidden px-4 py-4 sm:px-6 text-slate-600 md:table-cell">{{ $announcement->department?->name ?? 'General' }}</td>
                            <td class="px-4 py-4 sm:px-6">
                                @include('admin.announcements._status')
                            </td>
                            <td class="hidden px-4 py-4 sm:px-6 text-slate-600 lg:table-cell">{{ $announcement->published_at?->format('M j, Y H:i') ?? '—' }}</td>
                            <td class="px-4 py-4 sm:px-6">
                                <div class="flex flex-wrap justify-end gap-2">
                                    @if ($announcement->isPublished())
                                        <a href="{{ route('announcements.show', $announcement) }}" target="_blank" rel="noopener" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">View<span class="sr-only"> {{ $announcement->title }} on public site</span></a>
                                    @endif
                                    <a href="{{ route('admin.announcements.edit', $announcement) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">Edit<span class="sr-only"> {{ $announcement->title }}</span></a>
                                    <form method="POST" action="{{ route('admin.announcements.destroy', $announcement) }}" onsubmit="return confirm('Are you sure you want to delete this announcement? This action cannot be undone.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-red-200 px-3 py-2 text-xs font-medium text-red-700 hover:bg-red-50">Delete<span class="sr-only"> {{ $announcement->title }}</span></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center">
                                <p class="font-medium text-navy-900">No announcements found</p>
                                <p class="mt-2 text-sm text-slate-500">Create your first announcement to publish updates on the public website.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($announcements->hasPages())
        <div class="mt-6">
            {{ $announcements->links() }}
        </div>
    @endif
@endsection
