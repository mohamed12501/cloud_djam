@extends('layouts.public')

@section('title', $announcement->title.' - DJAM University')
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags($announcement->content), 150))

@section('content')
    <section class="bg-navy-900 py-14 text-white">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            <a href="{{ route('announcements.index') }}" class="inline-flex items-center text-sm font-medium text-blue-200 hover:text-white">&larr; Back to announcements</a>
            <div class="mt-6 flex flex-wrap items-center gap-3 text-sm text-slate-300">
                @if ($announcement->department)
                    <a href="{{ route('departments.show', $announcement->department) }}" class="rounded-full bg-white/10 px-3 py-1 font-medium text-white hover:bg-white/20">{{ $announcement->department->name }}</a>
                @else
                    <span class="rounded-full bg-white/10 px-3 py-1 font-medium text-white">General</span>
                @endif
                <span>Published {{ $announcement->published_at?->format('F j, Y') }}</span>
            </div>
            <h1 class="mt-5 text-3xl font-semibold tracking-tight sm:text-4xl">{{ $announcement->title }}</h1>
        </div>
    </section>

    <section class="mx-auto max-w-4xl px-4 py-14 sm:px-6 lg:px-8">
        <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-10">
            <div class="prose prose-slate max-w-none whitespace-pre-line text-slate-700 leading-7">{{ $announcement->content }}</div>
        </article>

        <div class="mt-8">
            <a href="{{ route('announcements.index') }}" class="inline-flex rounded-xl border border-slate-200 bg-white px-5 py-3 text-sm font-medium text-navy-900 hover:bg-slate-100">Back to all announcements</a>
        </div>
    </section>
@endsection
