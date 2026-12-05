@extends('layouts.public')

@section('title', 'Page Not Found - DJAM University')

@section('content')
    <section class="mx-auto flex max-w-3xl flex-col items-center px-4 py-24 text-center sm:px-6 lg:px-8">
        <p class="text-sm font-semibold uppercase tracking-wider text-blue-600">Error 404</p>
        <h1 class="mt-3 text-4xl font-semibold tracking-tight text-navy-900">Page not found</h1>
        <p class="mt-4 max-w-xl text-slate-600">The page or announcement you are looking for does not exist, has been removed, or is not yet published.</p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <a href="{{ route('home') }}" class="rounded-xl bg-navy-900 px-5 py-3 text-sm font-semibold text-white hover:bg-navy-800">Go to homepage</a>
            <a href="{{ route('announcements.index') }}" class="rounded-xl border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-navy-900 hover:bg-slate-100">Browse announcements</a>
        </div>
    </section>
@endsection
