{{-- إدارة الفريق: المهام المشتركة وأعضاؤها + عبء العمل لكل موظف. الإضافة/الإزالة/التحويل من صفحة المهمة --}}
@extends('layouts.app')
@section('title', 'إدارة الفريق')
@section('content')
<x-page-header title="إدارة الفريق" description="المهام المشتركة وتوزيع الأدوار وعبء العمل" />
<div class="grid gap-6 lg:grid-cols-3">
    <div class="card lg:col-span-2">
        <div class="card-header"><div class="card-title">المهام المشتركة النشطة</div></div>
        <div class="card-content grid gap-3">
            @forelse ($tasks as $t)
                <div class="rounded-lg border p-4 grid gap-3">
                    <div class="flex items-start justify-between gap-2">
                        <div><a href="{{ route('admin.tasks.show', $t) }}" class="font-medium hover:underline">{{ $t->title }}</a>@if($t->project)<p class="text-xs text-muted-foreground">{{ $t->project->name }}</p>@endif</div>
                        <x-status :value="$t->status" />
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($t->members as $m)
                            <span class="inline-flex items-center gap-1.5 rounded-full border ps-1 pe-2.5 py-0.5 text-xs"><x-avatar :user="$m" size="size-5" class="text-[9px]" />{{ $m->name }}@if($m->pivot->role === 'owner')<span class="text-muted-foreground">· مسؤول</span>@endif</span>
                        @endforeach
                    </div>
                    <a href="{{ route('admin.tasks.show', $t) }}" class="btn btn-outline btn-sm justify-self-start"><x-icon name="users" /> إدارة الأعضاء</a>
                </div>
            @empty
                <x-empty title="لا توجد مهام مشتركة نشطة" icon="users" />
            @endforelse
        </div>
    </div>
    <div class="card">
        <div class="card-header"><div class="card-title">عبء العمل</div><div class="card-description">المهام المفتوحة لكل موظف</div></div>
        <div class="card-content grid gap-3">
            @php $max = max(1, $workload->max('open_tasks_count')); @endphp
            @foreach ($workload as $u)
                <a href="{{ route('admin.tasks.index', ['user_id' => $u->id]) }}" class="grid gap-1.5 hover:opacity-80">
                    <div class="flex justify-between text-sm"><span>{{ $u->name }}</span><span class="tabular-nums text-muted-foreground">{{ $u->open_tasks_count }}</span></div>
                    <x-progress :value="$u->open_tasks_count / $max * 100" />
                </a>
            @endforeach
        </div>
    </div>
</div>
@endsection
