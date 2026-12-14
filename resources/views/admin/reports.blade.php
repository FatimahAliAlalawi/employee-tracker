{{-- تقارير المهام + زر تصدير CSV (يحمل نفس فلاتر الصفحة) --}}
@extends('layouts.app')
@section('title', 'تقارير المهام')
@section('content')
<x-page-header title="تقارير المهام" description="تحليل الإنجاز والإنتاجية">
    <a href="{{ route('admin.reports.export', request()->query()) }}" class="btn btn-default"><x-icon name="download" /> تصدير CSV</a>
</x-page-header>

<form class="card py-4 mb-4"><div class="px-4 grid gap-3 sm:grid-cols-5 items-end">
    <x-field label="من تاريخ الإنشاء"><input type="date" name="from" value="{{ request('from') }}" class="input"></x-field>
    <x-field label="إلى"><input type="date" name="to" value="{{ request('to') }}" class="input"></x-field>
    <x-field label="الحالة"><select name="status" class="input"><option value="">الكل</option>@foreach (\App\Models\Task::STATUSES as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach<option value="overdue" @selected(request('status') === 'overdue')>المتأخرة</option></select></x-field>
    <x-field label="القسم"><select name="department_id" class="input"><option value="">الكل</option>@foreach ($departments as $d)<option value="{{ $d->id }}" @selected(request('department_id') == $d->id)>{{ $d->name }}</option>@endforeach</select></x-field>
    <button class="btn btn-outline">تطبيق</button>
</div></form>

@php
    $done = $tasks->where('status', 'done')->count();
    $overdue = $tasks->filter->isOverdue()->count();
@endphp
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5 mb-6">
    <x-stat label="إجمالي المهام" :value="$tasks->count()" />
    <x-stat label="المنجزة" :value="$done" tone="success" />
    <x-stat label="غير المكتملة" :value="$tasks->count() - $done" />
    <x-stat label="المتأخرة" :value="$overdue" tone="destructive" />
    <x-stat label="متوسط الإنجاز" :value="(int) round($tasks->avg('progress') ?? 0) . '%'" />
</div>

<div class="grid gap-6 lg:grid-cols-3">
    <div class="card lg:col-span-2 py-0">
        <div class="card-header pt-6"><div class="card-title">حسب الموظف</div></div>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>الموظف</th><th>القسم</th><th>الإجمالي</th><th>المنجزة</th><th>المفتوحة</th><th>المتأخرة</th><th>متوسط الإنجاز</th></tr></thead>
            <tbody>
            @forelse ($byEmployee as $r)
                <tr>
                    <td class="font-medium">{{ $r['user']->name }}</td>
                    <td class="text-muted-foreground">{{ $r['user']->department?->name }}</td>
                    <td class="tabular-nums">{{ $r['total'] }}</td>
                    <td class="tabular-nums text-success">{{ $r['done'] }}</td>
                    <td class="tabular-nums">{{ $r['open'] }}</td>
                    <td class="tabular-nums {{ $r['overdue'] ? 'text-destructive' : '' }}">{{ $r['overdue'] }}</td>
                    <td class="w-36"><div class="flex items-center gap-2"><x-progress :value="$r['avg']" /><span class="text-xs tabular-nums">{{ $r['avg'] }}%</span></div></td>
                </tr>
            @empty
                <tr><td colspan="7"><x-empty /></td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>
    <div class="card">
        <div class="card-header"><div class="card-title">حسب الأولوية</div></div>
        <div class="card-content grid gap-3">
            @foreach (\App\Models\Task::PRIORITIES as $k => $l)
                @php $c = $tasks->where('priority', $k)->count(); @endphp
                <div class="grid gap-1.5"><div class="flex justify-between text-sm"><span>{{ $l }}</span><span class="tabular-nums">{{ $c }}</span></div><x-progress :value="$tasks->count() ? $c / $tasks->count() * 100 : 0" /></div>
            @endforeach
        </div>
    </div>
</div>
@endsection
