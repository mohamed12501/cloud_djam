@extends('layouts.public')

@section('title', 'Announcements - DJAM University')
@section('meta_description', 'Read the latest official announcements from DJAM University.')

@section('content')
    <section class="bg-navy-900 py-14 text-white">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <p class="text-sm font-semibold uppercase tracking-wider text-blue-200">Official Updates</p>
            <h1 class="mt-2 text-4xl font-semibold tracking-tight">Announcements</h1>
            <p class="mt-3 max-w-2xl text-slate-300">Stay up to date with the latest news, academic notices, and official communications from DJAM University.</p>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="grid gap-6 md:grid-cols-2 xl:grid-cols-3">
            @forelse ($announcements as $announcement)
                <article class="flex flex-col rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                        <span class="rounded-full bg-blue-100 px-2.5 py-1 font-medium text-navy-800">{{ $announcement->department?->name ?? 'General' }}</span>
                        <span>{{ $announcement->published_at?->format('F j, Y') }}</span>
                    </div>
                    <h2 class="mt-4 text-xl font-semibold text-navy-900">
                        <a href="{{ route('announcements.show', $announcement) }}" class="hover:text-blue-600">{{ $announcement->title }}</a>
                    </h2>
                    <p class="mt-3 flex-1 text-sm leading-6 text-slate-600">{{ \Illuminate\Support\Str::limit(strip_tags($announcement->content), 160) }}</p>
                    <div class="mt-6">
                        <a href="{{ route('announcements.show', $announcement) }}" class="inline-flex items-center text-sm font-medium text-blue-600 hover:text-navy-900">Read full announcement &rarr;</a>
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center md:col-span-2 xl:col-span-3">
                    <h2 class="text-lg font-semibold text-navy-900">No announcements published</h2>
                    <p class="mt-2 text-sm text-slate-600">Check back later for official university updates and announcements.</p>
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
