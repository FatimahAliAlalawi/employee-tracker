{{--
    تفاصيل المشروع + سلسلة المهام (Project Chain).
    الأسهم ↑↓ تغير ترتيب المهمة (chain_order). "فك الارتباط" يخرج المهمة من المشروع دون حذفها.
--}}
@extends('layouts.app')
@section('title', $project->name)
@section('content')
<x-page-header :title="$project->name" :description="$project->description">
    <a href="{{ route('admin.projects.index') }}" class="btn btn-outline"><x-icon name="chevron-left" /> المشاريع</a>
    <x-dialog title="مهمة مشتركة جديدة في المشروع" width="max-w-xl">
        <x-slot:trigger><button type="button" class="btn btn-default"><x-icon name="plus" /> مهمة جديدة</button></x-slot:trigger>
        <form method="POST" action="{{ route('admin.projects.tasks.create', $project) }}" class="grid gap-4">@csrf
            <x-field label="العنوان"><input name="title" class="input" required></x-field>
            <x-field label="الوصف"><textarea name="description" class="textarea"></textarea></x-field>
            <div class="grid grid-cols-2 gap-3">
                <x-field label="الأولوية"><select name="priority" class="input">@foreach (\App\Models\Task::PRIORITIES as $k => $l)<option value="{{ $k }}" @selected($k === 'medium')>{{ $l }}</option>@endforeach</select></x-field>
                <x-field label="التسليم"><input type="date" name="due_date" class="input"></x-field>
            </div>
            <x-field label="الموظفون (أول مختار = المسؤول)">
                <div class="max-h-48 overflow-y-auto grid gap-1 rounded-md border p-1">
                    @foreach ($users as $u)<label class="flex items-center gap-2 rounded-sm px-2 py-1 hover:bg-accent text-sm"><input type="checkbox" name="members[]" value="{{ $u->id }}" class="checkbox"> {{ $u->name }}</label>@endforeach
                </div>
            </x-field>
            <button class="btn btn-default">إنشاء وربط بالمشروع</button>
        </form>
    </x-dialog>
    <x-dialog title="تعديل المشروع">
        <x-slot:trigger><button type="button" class="btn btn-outline btn-icon"><x-icon name="pencil" /></button></x-slot:trigger>
        <form method="POST" action="{{ route('admin.projects.update', $project) }}" class="grid gap-4">@csrf @method('PUT')
            <x-field label="الاسم"><input name="name" class="input" value="{{ $project->name }}" required></x-field>
            <x-field label="الوصف"><textarea name="description" class="textarea">{{ $project->description }}</textarea></x-field>
            <x-field label="الحالة"><select name="status" class="input">@foreach (['active' => 'نشط', 'completed' => 'مكتمل', 'archived' => 'مؤرشف'] as $k => $l)<option value="{{ $k }}" @selected($project->status === $k)>{{ $l }}</option>@endforeach</select></x-field>
            <button class="btn btn-default">حفظ</button>
        </form>
        <form method="POST" action="{{ route('admin.projects.destroy', $project) }}" onsubmit="return confirm('حذف المشروع؟ المهام لن تُحذف.')" class="border-t pt-4">@csrf @method('DELETE')<button class="btn btn-ghost text-destructive w-full"><x-icon name="trash" /> حذف المشروع</button></form>
    </x-dialog>
</x-page-header>

<div class="grid gap-4 sm:grid-cols-3 mb-6">
    <x-stat label="نسبة الإنجاز" :value="$project->progress() . '%'" icon="trending" />
    <x-stat label="عدد المهام" :value="$project->tasks->count()" icon="list-todo" />
    <x-stat label="المكتملة" :value="$project->tasks->where('status', 'done')->count()" icon="check" />
</div>

<div class="grid gap-6 lg:grid-cols-3">
    <div class="card lg:col-span-2">
        <div class="card-header"><div class="card-title">سلسلة المهام (Project Chain)</div><div class="card-description">ترتيب تنفيذ المهام المترابطة</div></div>
        <div class="card-content">
            @forelse ($project->tasks as $i => $t)
                <div class="flex gap-4">
                    <div class="flex flex-col items-center">
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-full border-2 text-xs font-medium {{ $t->status === 'done' ? 'bg-success border-success text-white' : ($t->status === 'in_progress' ? 'border-info text-info' : '') }}">@if($t->status === 'done')<x-icon name="check" />@else{{ $i + 1 }}@endif</span>
                        @unless ($loop->last)<span class="w-0.5 flex-1 bg-border my-1"></span>@endunless
                    </div>
                    <div class="flex-1 pb-6 min-w-0">
                        <div class="rounded-lg border p-3 grid gap-2">
                            <div class="flex items-start justify-between gap-2"><a href="{{ route('admin.tasks.show', $t) }}" class="font-medium hover:underline">{{ $t->title }}</a><x-status :value="$t->status" /></div>
                            <div class="flex items-center gap-3"><x-progress :value="$t->progress" class="flex-1" /><span class="text-xs tabular-nums">{{ $t->progress }}%</span></div>
                            <div class="flex items-center justify-between">
                                <div class="flex -space-x-1.5 space-x-reverse">@foreach ($t->members as $m)<x-avatar :user="$m" size="size-6" class="ring-2 ring-card text-[10px]" />@endforeach</div>
                                <div class="flex gap-1">
                                    @unless ($loop->first)<form method="POST" action="{{ route('admin.projects.move', [$project, $t, 'up']) }}">@csrf<button class="btn btn-ghost btn-icon size-7" title="أعلى"><x-icon name="arrow-up" /></button></form>@endunless
                                    @unless ($loop->last)<form method="POST" action="{{ route('admin.projects.move', [$project, $t, 'down']) }}">@csrf<button class="btn btn-ghost btn-icon size-7" title="أسفل"><x-icon name="arrow-down" /></button></form>@endunless
                                    <form method="POST" action="{{ route('admin.projects.unlink', [$project, $t]) }}" onsubmit="return confirm('فك ارتباط المهمة بالمشروع؟')">@csrf<button class="btn btn-ghost btn-sm text-muted-foreground">فك الارتباط</button></form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <x-empty title="لا توجد مهام في المشروع" icon="folder">أنشئ مهمة جديدة أو اربط مهمة موجودة</x-empty>
            @endforelse
        </div>
    </div>
    <div class="card content-start">
        <div class="card-header"><div class="card-title">ربط مهمة موجودة</div></div>
        <div class="card-content">
            <form method="POST" action="{{ route('admin.projects.link', $project) }}" class="grid gap-3">@csrf
                <select name="task_id" class="input" required>@foreach ($unlinked as $t)<option value="{{ $t->id }}">{{ $t->title }}</option>@endforeach</select>
                <button class="btn btn-outline" @disabled($unlinked->isEmpty())><x-icon name="link" /> ربط بالمشروع</button>
            </form>
        </div>
    </div>
</div>
@endsection
