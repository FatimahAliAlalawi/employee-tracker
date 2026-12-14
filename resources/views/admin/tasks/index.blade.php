{{-- متابعة المهام (الإدارة): تصفية شاملة + جدول --}}
@extends('layouts.app')
@section('title', 'متابعة المهام')
@section('content')
<x-page-header title="متابعة المهام" description="جميع المهام المسندة للموظفين">
    <a href="{{ route('admin.tasks.create') }}" class="btn btn-default"><x-icon name="plus" /> مهمة جديدة</a>
</x-page-header>

<div class="grid gap-4 sm:grid-cols-5 mb-4">
    @foreach (\App\Models\Task::STATUSES as $k => $l)
        <x-stat :label="$l" :value="$counts[$k] ?? 0" :href="route('admin.tasks.index', ['status' => $k])" />
    @endforeach
    <x-stat label="متأخرة" :value="$overdueCount" tone="destructive" :href="route('admin.tasks.index', ['overdue' => 1])" />
</div>

<form class="card py-4 mb-4"><div class="px-4 grid gap-3 sm:grid-cols-3 lg:grid-cols-7 items-end">
    <x-field label="بحث" class="lg:col-span-2"><input name="q" value="{{ request('q') }}" class="input" placeholder="عنوان المهمة..."></x-field>
    <x-field label="الحالة"><select name="status" class="input"><option value="">الكل</option>@foreach (\App\Models\Task::STATUSES as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach</select></x-field>
    <x-field label="الأولوية"><select name="priority" class="input"><option value="">الكل</option>@foreach (\App\Models\Task::PRIORITIES as $k => $l)<option value="{{ $k }}" @selected(request('priority') === $k)>{{ $l }}</option>@endforeach</select></x-field>
    <x-field label="الموظف"><select name="user_id" class="input"><option value="">الكل</option>@foreach ($users as $u)<option value="{{ $u->id }}" @selected(request('user_id') == $u->id)>{{ $u->name }}</option>@endforeach</select></x-field>
    <x-field label="المشروع"><select name="project_id" class="input"><option value="">الكل</option>@foreach ($projects as $p)<option value="{{ $p->id }}" @selected(request('project_id') == $p->id)>{{ $p->name }}</option>@endforeach</select></x-field>
    <button class="btn btn-default"><x-icon name="search" /> تصفية</button>
</div></form>

<div class="card py-0">
    @if ($tasks->count())
    <div class="table-wrap"><table class="table">
        <thead><tr><th>المهمة</th><th>المسؤول</th><th>الفريق</th><th>الأولوية</th><th>الحالة</th><th>الإنجاز</th><th>التسليم</th><th>آخر تحديث</th></tr></thead>
        <tbody>
        @foreach ($tasks as $t)
            <tr class="cursor-pointer" onclick="location='{{ route('admin.tasks.show', $t) }}'">
                <td class="max-w-72"><p class="font-medium truncate">{{ $t->title }}</p>@if($t->project)<p class="text-xs text-muted-foreground">{{ $t->project->name }}</p>@endif</td>
                <td>{{ $t->owner?->name ?? '—' }}</td>
                <td><div class="flex -space-x-2 space-x-reverse">@foreach ($t->members->take(4) as $m)<x-avatar :user="$m" size="size-7" class="ring-2 ring-background" />@endforeach @if($t->members->count() > 4)<span class="text-xs ps-3">+{{ $t->members->count() - 4 }}</span>@endif</div></td>
                <td><x-status :value="$t->priority" kind="priority" /></td>
                <td><x-status :value="$t->status" /></td>
                <td class="w-32"><div class="flex items-center gap-2"><x-progress :value="$t->progress" /><span class="text-xs tabular-nums w-8">{{ $t->progress }}%</span></div></td>
                <td class="tabular-nums {{ $t->isOverdue() ? 'text-destructive font-medium' : '' }}">{{ $t->due_date?->format('Y-m-d') ?? '—' }}</td>
                <td class="text-xs text-muted-foreground">{{ $t->updated_at->diffForHumans() }}</td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    <div class="p-4">{{ $tasks->links() }}</div>
    @else
        <x-empty title="لا توجد مهام مطابقة" icon="list-todo" />
    @endif
</div>
@endsection
