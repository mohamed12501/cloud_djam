@extends('layouts.public')

@section('title', 'DJAM University - Official Portal')
@section('meta_description', 'Welcome to DJAM University. Explore academic departments, official information, and the latest university announcements.')

@section('content')
    <section class="relative overflow-hidden bg-navy-950 text-white">
        <div class="absolute inset-0 bg-[radial-gradient(circle_at_top_right,_rgba(59,130,196,0.28),_transparent_45%),radial-gradient(circle_at_bottom_left,_rgba(255,255,255,0.08),_transparent_35%)]"></div>
        <div class="relative mx-auto grid max-w-7xl gap-12 px-4 py-20 sm:px-6 lg:grid-cols-2 lg:px-8 lg:py-24">
            <div>
                <p class="inline-flex rounded-full border border-white/15 bg-white/5 px-4 py-1.5 text-xs font-semibold uppercase tracking-[0.2em] text-blue-200">Official University Portal</p>
                <h1 class="mt-6 max-w-xl text-4xl font-semibold tracking-tight text-white sm:text-5xl lg:text-6xl">Shaping minds, building the future.</h1>
                <p class="mt-6 max-w-xl text-base leading-7 text-slate-300 sm:text-lg">DJAM University is a fictional academic institution dedicated to excellence in teaching, research, and community engagement. Stay informed with official announcements and explore our academic departments.</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('announcements.index') }}" class="rounded-xl bg-white px-5 py-3 text-sm font-semibold text-navy-900 hover:bg-blue-100">Browse Announcements</a>
                    <a href="{{ route('departments.index') }}" class="rounded-xl border border-white/20 px-5 py-3 text-sm font-semibold text-white hover:bg-white/10">Explore Departments</a>
                </div>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="rounded-2xl border border-white/10 bg-white/5 p-6 backdrop-blur">
                    <p class="text-sm text-blue-200">Academic Excellence</p>
                    <p class="mt-3 text-3xl font-semibold">{{ $departmentCount }}</p>
                    <p class="mt-1 text-sm text-slate-300">{{ \Illuminate\Support\Str::plural('Academic department', $departmentCount) }} serving diverse disciplines.</p>
                </div>
                <div class="rounded-2xl border border-white/10 bg-white/5 p-6 backdrop-blur">
                    <p class="text-sm text-blue-200">Official Updates</p>
                    <p class="mt-3 text-3xl font-semibold">{{ $publishedAnnouncementCount }}</p>
                    <p class="mt-1 text-sm text-slate-300">{{ \Illuminate\Support\Str::plural('Published announcement', $publishedAnnouncementCount) }}, open to everyone.</p>
                </div>
                <div class="rounded-2xl border border-white/10 bg-white/5 p-6 backdrop-blur sm:col-span-2">
                    <p class="text-sm text-blue-200">Our Mission</p>
                    <p class="mt-3 text-sm leading-6 text-slate-300">To provide a transparent, reliable, and modern digital platform where students, faculty, and visitors can access university information and official communications in one place.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
        <div class="flex items-end justify-between gap-4">
            <div>
                <p class="text-sm font-semibold uppercase tracking-wider text-blue-600">Latest Updates</p>
                <h2 class="mt-2 text-3xl font-semibold tracking-tight text-navy-900">Recent Announcements</h2>
                <p class="mt-2 text-sm text-slate-600">Official news and updates from DJAM University.</p>
            </div>
            <a href="{{ route('announcements.index') }}" class="hidden rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium text-navy-900 hover:bg-slate-100 sm:inline-flex">View all</a>
        </div>

        <div class="mt-8 grid gap-6 lg:grid-cols-3">
            @forelse ($recentAnnouncements as $announcement)
                <article class="flex flex-col rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="flex items-center gap-2 text-xs text-slate-500">
                        <span class="rounded-full bg-blue-100 px-2.5 py-1 font-medium text-navy-800">{{ $announcement->department?->name ?? 'General' }}</span>
                        <span>{{ $announcement->published_at?->format('M j, Y') }}</span>
                    </div>
                    <h3 class="mt-4 text-lg font-semibold text-navy-900">
                        <a href="{{ route('announcements.show', $announcement) }}" class="hover:text-blue-600">{{ $announcement->title }}</a>
                    </h3>
                    <p class="mt-3 flex-1 text-sm leading-6 text-slate-600">{{ \Illuminate\Support\Str::limit(strip_tags($announcement->content), 140) }}</p>
                    <a href="{{ route('announcements.show', $announcement) }}" class="mt-5 inline-flex text-sm font-medium text-blue-600 hover:text-navy-900">Read announcement &rarr;</a>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center lg:col-span-3">
                    <p class="text-base font-medium text-navy-900">No announcements yet</p>
                    <p class="mt-2 text-sm text-slate-600">Official announcements will appear here once published by the administration.</p>
                </div>
            @endforelse
        </div>

        <div class="mt-6 sm:hidden">
            <a href="{{ route('announcements.index') }}" class="inline-flex rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium text-navy-900 hover:bg-slate-100">View all announcements</a>
        </div>
    </section>

    <section class="border-y border-slate-200 bg-white">
        <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
            <div class="flex items-end justify-between gap-4">
                <div>
                    <p class="text-sm font-semibold uppercase tracking-wider text-blue-600">Academics</p>
                    <h2 class="mt-2 text-3xl font-semibold tracking-tight text-navy-900">Our Departments</h2>
                    <p class="mt-2 text-sm text-slate-600">Discover the academic disciplines that define DJAM University.</p>
                </div>
                <a href="{{ route('departments.index') }}" class="hidden rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium text-navy-900 hover:bg-slate-100 sm:inline-flex">All departments</a>
            </div>

            <div class="mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @forelse ($departments as $department)
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-6">
                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-navy-900 text-sm font-semibold text-white">{{ strtoupper(substr($department->name, 0, 1)) }}</div>
                        <h3 class="mt-4 text-lg font-semibold text-navy-900"><a href="{{ route('departments.show', $department) }}" class="hover:text-blue-600">{{ $department->name }}</a></h3>
                        <p class="mt-2 text-sm leading-6 text-slate-600">{{ \Illuminate\Support\Str::limit($department->description, 120) }}</p>
                    </div>
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-10 text-center md:col-span-2 lg:col-span-3">
                        <p class="text-base font-medium text-navy-900">Departments coming soon</p>
                        <p class="mt-2 text-sm text-slate-600">Department information will be available here once added.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </section>
@endsection
