@extends('layouts.public')

@section('title', 'Departments - DJAM University')
@section('meta_description', 'Explore the academic departments at DJAM University.')

@section('content')
    <section class="bg-navy-900 py-14 text-white">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <p class="text-sm font-semibold uppercase tracking-wider text-blue-200">Academics</p>
            <h1 class="mt-2 text-4xl font-semibold tracking-tight">Academic Departments</h1>
            <p class="mt-3 max-w-2xl text-slate-300">DJAM University offers a diverse range of academic disciplines, each committed to quality education, research, and student success.</p>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="grid gap-6 md:grid-cols-2 xl:grid-cols-3">
            @forelse ($departments as $department)
                <article class="flex flex-col rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="flex items-start justify-between gap-4">
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-navy-900 text-sm font-bold text-white">{{ strtoupper(substr($department->name, 0, 1)) }}</div>
                        <span class="rounded-full bg-blue-100 px-3 py-1 text-xs font-medium text-navy-800">{{ $department->announcements_count }} {{ \Illuminate\Support\Str::plural('announcement', $department->announcements_count) }}</span>
                    </div>
                    <h2 class="mt-5 text-xl font-semibold text-navy-900">
                        <a href="{{ route('departments.show', $department) }}" class="hover:text-blue-600">{{ $department->name }}</a>
                    </h2>
                    <p class="mt-3 flex-1 text-sm leading-6 text-slate-600">{{ \Illuminate\Support\Str::limit($department->description, 220) }}</p>
                    <a href="{{ route('departments.show', $department) }}" class="mt-5 inline-flex text-sm font-medium text-blue-600 hover:text-navy-900">View department &rarr;</a>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center md:col-span-2 xl:col-span-3">
                    <h2 class="text-lg font-semibold text-navy-900">No departments available</h2>
                    <p class="mt-2 text-sm text-slate-600">Department information will be published here when available.</p>
                </div>
            @endforelse
        </div>
    </section>
@endsection
