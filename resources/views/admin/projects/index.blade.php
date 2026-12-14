@extends('layouts.app')
@section('title', 'المشاريع')
@section('content')
<x-page-header title="المشاريع" description="ربط عدة مهام ضمن مشروع واحد ومتابعة إنجازه">
    <x-dialog title="مشروع جديد">
        <x-slot:trigger><button type="button" class="btn btn-default"><x-icon name="plus" /> مشروع جديد</button></x-slot:trigger>
        <form method="POST" action="{{ route('admin.projects.store') }}" class="grid gap-4">@csrf
            <x-field label="اسم المشروع"><input name="name" class="input" required></x-field>
            <x-field label="وصف المشروع"><textarea name="description" class="textarea"></textarea></x-field>
            <button class="btn btn-default">إنشاء</button>
        </form>
    </x-dialog>
</x-page-header>
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
    @forelse ($projects as $p)
        <a href="{{ route('admin.projects.show', $p) }}" class="card hover:shadow-md transition">
            <div class="card-header"><div class="flex items-start justify-between gap-2"><div class="card-title">{{ $p->name }}</div><x-status :value="$p->status" kind="project" /></div><div class="card-description line-clamp-2">{{ $p->description ?: 'بدون وصف' }}</div></div>
            <div class="card-content grid gap-2">
                <div class="flex justify-between text-sm"><span class="text-muted-foreground">{{ $p->tasks_count }} مهمة · {{ $p->tasks->where('status', 'done')->count() }} مكتملة</span><span class="tabular-nums font-medium">{{ $p->progress() }}%</span></div>
                <x-progress :value="$p->progress()" />
            </div>
        </a>
    @empty
        <div class="card sm:col-span-3"><x-empty title="لا توجد مشاريع" icon="folder" /></div>
    @endforelse
</div>
@endsection
