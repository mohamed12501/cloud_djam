@extends('layouts.public')

@section('title', $department->name.' - DJAM University')
@section('meta_description', \Illuminate\Support\Str::limit($department->description, 150))

@section('content')
    <section class="bg-navy-900 py-14 text-white">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <a href="{{ route('departments.index') }}" class="inline-flex items-center text-sm font-medium text-blue-200 hover:text-white">&larr; All departments</a>
            <div class="mt-6 flex items-center gap-4">
                <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-white/10 text-lg font-bold">{{ strtoupper(mb_substr($department->name, 0, 1)) }}</div>
                <div>
                    <p class="text-sm font-semibold uppercase tracking-wider text-blue-200">Academic Department</p>
                    <h1 class="mt-1 text-3xl font-semibold tracking-tight sm:text-4xl">{{ $department->name }}</h1>
                </div>
            </div>
            <p class="mt-6 max-w-3xl whitespace-pre-line leading-7 text-slate-300">{{ $department->description }}</p>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-semibold uppercase tracking-wider text-blue-600">Department Updates</p>
                <h2 class="mt-2 text-2xl font-semibold tracking-tight text-navy-900">Announcements</h2>
            </div>
            <p class="text-sm text-slate-500">{{ $announcements->total() }} published {{ \Illuminate\Support\Str::plural('announcement', $announcements->total()) }}</p>
        </div>

        <div class="mt-8 grid gap-6 md:grid-cols-2 xl:grid-cols-3">
            @forelse ($announcements as $announcement)
                <article class="flex flex-col rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <p class="text-xs text-slate-500">{{ $announcement->published_at?->format('F j, Y') }}</p>
                    <h3 class="mt-3 text-lg font-semibold text-navy-900">
                        <a href="{{ route('announcements.show', $announcement) }}" class="hover:text-blue-600">{{ $announcement->title }}</a>
                    </h3>
                    <p class="mt-3 flex-1 text-sm leading-6 text-slate-600">{{ \Illuminate\Support\Str::limit($announcement->content, 160) }}</p>
                    <a href="{{ route('announcements.show', $announcement) }}" class="mt-5 inline-flex text-sm font-medium text-blue-600 hover:text-navy-900">Read announcement &rarr;</a>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center md:col-span-2 xl:col-span-3">
                    <h3 class="text-lg font-semibold text-navy-900">No announcements yet</h3>
                    <p class="mt-2 text-sm text-slate-600">This department has not published any announcements.</p>
                </div>
            @endforelse
        </div>

        @if ($announcements->hasPages())
            <div class="mt-10">
                {{ $announcements->links() }}
            </div>
        @endif
    </section>
@endsection
