@extends('layouts.admin')

@section('title', 'Departments - DJAM Admin')

@section('content')
    <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm font-semibold uppercase tracking-wider text-blue-600">Management</p>
            <h1 class="mt-2 text-3xl font-semibold tracking-tight text-navy-900">Departments</h1>
            <p class="mt-2 text-sm text-slate-600">Create, edit, and remove academic departments shown on the public website.</p>
        </div>
        <a href="{{ route('admin.departments.create') }}" class="inline-flex rounded-xl bg-navy-900 px-4 py-3 text-sm font-semibold text-white hover:bg-navy-800">Create Department</a>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="relative overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-slate-600">
                    <tr>
                        <th class="px-4 py-3 font-medium sm:px-6">Name</th>
                        <th class="hidden px-4 py-3 font-medium sm:px-6 md:table-cell">Announcements</th>
                        <th class="px-4 py-3 text-right font-medium sm:px-6">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse ($departments as $department)
                        <tr>
                            <td class="px-4 py-4 sm:px-6">
                                <div class="font-medium text-navy-900">{{ $department->name }}</div>
                                <div class="mt-1 max-w-xl text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($department->description, 110) }}</div>
                                <div class="mt-1 text-xs text-slate-500 md:hidden">{{ $department->announcements_count }} {{ \Illuminate\Support\Str::plural('announcement', $department->announcements_count) }}</div>
                            </td>
                            <td class="hidden px-4 py-4 text-slate-600 sm:px-6 md:table-cell">
                                {{ $department->announcements_count }} total
                                <span class="text-slate-400">&middot;</span>
                                {{ $department->published_announcements_count }} public
                            </td>
                            <td class="px-4 py-4 sm:px-6">
                                <div class="flex flex-wrap justify-end gap-2">
                                    <a href="{{ route('admin.departments.edit', $department) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">Edit<span class="sr-only"> {{ $department->name }}</span></a>
                                    @if ($department->announcements_count > 0)
                                        <button type="button" disabled class="cursor-not-allowed rounded-lg border border-slate-200 px-3 py-2 text-xs font-medium text-slate-400" title="Reassign or delete its {{ $department->announcements_count }} {{ \Illuminate\Support\Str::plural('announcement', $department->announcements_count) }} first">Delete<span class="sr-only"> {{ $department->name }} (unavailable: has announcements)</span></button>
                                    @else
                                        <form method="POST" action="{{ route('admin.departments.destroy', $department) }}" onsubmit="return confirm('Are you sure you want to delete this department? This action cannot be undone.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg border border-red-200 px-3 py-2 text-xs font-medium text-red-700 hover:bg-red-50">Delete<span class="sr-only"> {{ $department->name }}</span></button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-6 py-12 text-center">
                                <p class="font-medium text-navy-900">No departments found</p>
                                <p class="mt-2 text-sm text-slate-500">Create your first department to organise announcements.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <p class="mt-4 text-xs text-slate-500">Departments that still have announcements cannot be deleted. Reassign or delete those announcements first.</p>

    @if ($departments->hasPages())
        <div class="mt-6">
            {{ $departments->links() }}
        </div>
    @endif
@endsection
