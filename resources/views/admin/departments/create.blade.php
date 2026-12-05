@extends('layouts.admin')

@section('title', 'Create Department - DJAM Admin')

@section('content')
    <div class="mb-8">
        <a href="{{ route('admin.departments.index') }}" class="text-sm font-medium text-blue-600 hover:text-navy-900">&larr; Back to departments</a>
        <h1 class="mt-3 text-3xl font-semibold tracking-tight text-navy-900">Create Department</h1>
        <p class="mt-2 text-sm text-slate-600">Add a new academic department. It appears on the public website immediately.</p>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <form method="POST" action="{{ route('admin.departments.store') }}">
            @include('admin.departments._form', ['submitLabel' => 'Create Department'])
        </form>
    </div>
@endsection
