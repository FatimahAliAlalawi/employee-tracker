{{-- نتائج البحث العام (SearchController) --}}
@extends('layouts.app')
@section('title', 'بحث')
@section('content')
<x-page-header :title="'نتائج البحث: ' . $q" />
@if (mb_strlen($q) < 2)
    <div class="card"><x-empty title="اكتب حرفين على الأقل" icon="search" /></div>
@else
<div class="grid gap-6 lg:grid-cols-3">
    @foreach (['employees' => ['الموظفون', 'user'], 'tasks' => ['المهام', 'list-todo'], 'projects' => ['المشاريع', 'folder']] as $k => [$label, $icon])
        <div class="card content-start">
            <div class="card-header"><div class="card-title flex items-center gap-2"><x-icon :name="$icon" /> {{ $label }} ({{ $results[$k]->count() }})</div></div>
            <div class="card-content grid gap-1">
                @forelse ($results[$k] as $r)
                    @php $url = match ($k) { 'employees' => route('admin.employees.edit', $r), 'tasks' => route('admin.tasks.show', $r), 'projects' => route('admin.projects.show', $r) }; @endphp
                    <a href="{{ $url }}" class="rounded-md px-2 py-2 text-sm hover:bg-accent">{{ $r->name ?? $r->title }}</a>
                @empty
                    <p class="muted">لا نتائج</p>
                @endforelse
            </div>
        </div>
    @endforeach
</div>
@endif
@endsection
