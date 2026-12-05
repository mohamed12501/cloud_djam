<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name', 'DJAM'))</title>
    <meta name="description" content="@yield('meta_description', 'DJAM University - official information, departments, and announcements.')">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:text-navy-900 focus:shadow">Skip to main content</a>
    <div class="flex min-h-screen flex-col">
        <header class="sticky top-0 z-40 border-b border-slate-200/80 bg-white/95 backdrop-blur">
            <nav aria-label="Main" class="mx-auto flex max-w-7xl items-center justify-between px-4 py-4 sm:px-6 lg:px-8">
                <a href="{{ route('home') }}" class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-navy-900 text-sm font-bold tracking-wide text-white">DU</span>
                    <span>
                        <span class="block text-lg font-semibold leading-none text-navy-900">DJAM University</span>
                        <span class="block text-xs tracking-wide text-slate-500">Information & Announcements</span>
                    </span>
                </a>

                <button id="mobile-menu-button" type="button" class="inline-flex items-center justify-center rounded-lg border border-slate-200 p-2 text-slate-700 md:hidden" aria-controls="mobile-menu" aria-expanded="false" aria-label="Toggle navigation">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
                </button>

                <div class="hidden items-center gap-1 md:flex">
                    <a href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif class="rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('home') ? 'bg-blue-100 text-navy-900' : 'text-slate-700 hover:bg-slate-100 hover:text-navy-900' }}">Home</a>
                    <a href="{{ route('departments.index') }}" @if (request()->routeIs('departments.*')) aria-current="page" @endif class="rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('departments.*') ? 'bg-blue-100 text-navy-900' : 'text-slate-700 hover:bg-slate-100 hover:text-navy-900' }}">Departments</a>
                    <a href="{{ route('announcements.index') }}" @if (request()->routeIs('announcements.*')) aria-current="page" @endif class="rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('announcements.*') ? 'bg-blue-100 text-navy-900' : 'text-slate-700 hover:bg-slate-100 hover:text-navy-900' }}">Announcements</a>
                    <a href="{{ route('admin.login') }}" class="ml-2 rounded-lg border border-navy-900 px-4 py-2 text-sm font-medium text-navy-900 hover:bg-navy-900 hover:text-white">Admin</a>
                </div>
            </nav>

            <div id="mobile-menu" class="hidden border-t border-slate-200 bg-white px-4 py-3 md:hidden">
                <div class="flex flex-col gap-1">
                    <a href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif class="rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('home') ? 'bg-blue-100 text-navy-900' : 'text-slate-700 hover:bg-slate-100' }}">Home</a>
                    <a href="{{ route('departments.index') }}" @if (request()->routeIs('departments.*')) aria-current="page" @endif class="rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('departments.*') ? 'bg-blue-100 text-navy-900' : 'text-slate-700 hover:bg-slate-100' }}">Departments</a>
                    <a href="{{ route('announcements.index') }}" @if (request()->routeIs('announcements.*')) aria-current="page" @endif class="rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('announcements.*') ? 'bg-blue-100 text-navy-900' : 'text-slate-700 hover:bg-slate-100' }}">Announcements</a>
                    <a href="{{ route('admin.login') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-navy-900 hover:bg-slate-100">Admin</a>
                </div>
            </div>
        </header>

        <main id="main" class="flex-1">
            @yield('content')
        </main>

        <footer class="border-t border-slate-200 bg-navy-950 text-slate-200">
            <div class="mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:px-6 lg:grid-cols-3 lg:px-8">
                <div>
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/10 text-sm font-bold text-white">DU</span>
                        <div>
                            <p class="text-lg font-semibold text-white">DJAM University</p>
                            <p class="text-sm text-slate-400">Excellence in knowledge and innovation</p>
                        </div>
                    </div>
                    <p class="mt-4 max-w-sm text-sm leading-6 text-slate-400">A fictional university portal providing official information, academic departments, and timely announcements for students and staff.</p>
                </div>
                <div>
                    <p class="text-sm font-semibold uppercase tracking-wider text-white">Explore</p>
                    <div class="mt-4 flex flex-col gap-2 text-sm">
                        <a href="{{ route('home') }}" class="text-slate-400 hover:text-white">Home</a>
                        <a href="{{ route('departments.index') }}" class="text-slate-400 hover:text-white">Departments</a>
                        <a href="{{ route('announcements.index') }}" class="text-slate-400 hover:text-white">Announcements</a>
                    </div>
                </div>
                <div>
                    <p class="text-sm font-semibold uppercase tracking-wider text-white">Administration</p>
                    <div class="mt-4 flex flex-col gap-2 text-sm">
                        <a href="{{ route('admin.login') }}" class="text-slate-400 hover:text-white">Administrator Login</a>
                        <p class="text-slate-500">Manage official announcements securely.</p>
                    </div>
                </div>
            </div>
            <div class="border-t border-white/10 px-4 py-5 text-center text-sm text-slate-500">
                &copy; {{ date('Y') }} DJAM University. All rights reserved.
            </div>
        </footer>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const button = document.getElementById('mobile-menu-button');
            const menu = document.getElementById('mobile-menu');
            if (button && menu) {
                button.addEventListener('click', function () {
                    const expanded = button.getAttribute('aria-expanded') === 'true';
                    button.setAttribute('aria-expanded', String(!expanded));
                    menu.classList.toggle('hidden');
                });
            }
        });
    </script>
</body>
</html>
