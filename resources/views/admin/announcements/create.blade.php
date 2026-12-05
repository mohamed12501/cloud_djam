@extends('layouts.admin')

@section('title', 'Create Announcement - DJAM Admin')

@section('content')
    <div class="mb-8">
        <a href="{{ route('admin.announcements.index') }}" class="text-sm font-medium text-blue-600 hover:text-navy-900">&larr; Back to announcements</a>
        <h1 class="mt-3 text-3xl font-semibold tracking-tight text-navy-900">Create Announcement</h1>
        <p class="mt-2 text-sm text-slate-600">Add a new official announcement to the DJAM University portal.</p>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <form method="POST" action="{{ route('admin.announcements.store') }}">
            @include('admin.announcements._form', ['submitLabel' => 'Create Announcement'])
        </form>
    </div>
@endsection
