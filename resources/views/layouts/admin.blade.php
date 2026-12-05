<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin - '.config('app.name', 'DJAM'))</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
    <div class="min-h-screen">
        <header class="border-b border-navy-800 bg-navy-900 text-white">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-4 sm:px-6 lg:px-8">
                <div class="flex items-center gap-4">
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3">
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-white/10 text-sm font-bold">DU</span>
                        <div>
                            <p class="text-sm font-semibold uppercase tracking-wider text-blue-200">DJAM Admin</p>
                            <p class="text-xs text-slate-300">Content Management</p>
                        </div>
                    </a>
                    <nav class="hidden items-center gap-1 md:flex" aria-label="Admin">
                        <a href="{{ route('admin.dashboard') }}" class="rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.dashboard') ? 'bg-white/10 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">Dashboard</a>
                        <a href="{{ route('admin.announcements.index') }}" class="rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.announcements.*') ? 'bg-white/10 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">Announcements</a>
                        <a href="{{ route('admin.departments.index') }}" class="rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.departments.*') ? 'bg-white/10 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">Departments</a>
                        <a href="{{ route('home') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-300 hover:bg-white/10 hover:text-white" target="_blank" rel="noopener">View Site</a>
                    </nav>
                </div>
                <div class="flex items-center gap-3">
                    <span class="hidden text-sm text-slate-300 sm:block">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button type="submit" class="rounded-lg border border-white/20 px-3 py-2 text-sm font-medium text-white hover:bg-white/10">Logout</button>
                    </form>
                </div>
            </div>
            <div class="border-t border-white/10 px-4 py-2 md:hidden">
                <nav class="flex flex-wrap gap-2" aria-label="Admin (mobile)">
                    <a href="{{ route('admin.dashboard') }}" class="rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.dashboard') ? 'bg-white/10 text-white' : 'text-slate-300' }}">Dashboard</a>
                    <a href="{{ route('admin.announcements.index') }}" class="rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.announcements.*') ? 'bg-white/10 text-white' : 'text-slate-300' }}">Announcements</a>
                    <a href="{{ route('admin.departments.index') }}" class="rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.departments.*') ? 'bg-white/10 text-white' : 'text-slate-300' }}">Departments</a>
                    <a href="{{ route('home') }}" target="_blank" rel="noopener" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-300">View Site</a>
                </nav>
            </div>
        </header>

        <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('error'))
                <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                    {{ session('error') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                    <p class="font-medium">Please correct the following issues:</p>
                    <ul class="mt-2 list-disc space-y-1 pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</body>
</html>
