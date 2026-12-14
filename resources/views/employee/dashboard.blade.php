{{-- الصفحة الرئيسية للموظف: ملخص اليوم. البيانات من Employee\PortalController@dashboard --}}
@extends('layouts.app')
@section('title', 'الرئيسية')
@section('content')
<x-page-header :title="'مرحباً، ' . auth()->user()->name" :description="now()->translatedFormat('l j F Y')">
    <a href="{{ route('attendance.index') }}" class="btn btn-default"><x-icon name="clock" /> الحضور والانصراف</a>
    <a href="{{ route('updates.index') }}" class="btn btn-outline"><x-icon name="file-text" /> التحديث اليومي</a>
</x-page-header>

@unless ($updatedToday)
    <div class="alert mb-6 bg-warning/10 border-warning/40"><x-icon name="alert" class="mt-0.5 text-amber-600" />
        <div class="flex-1">لم ترسل التحديث اليومي بعد. <a href="{{ route('updates.index') }}" class="font-medium underline">أرسله الآن</a></div>
    </div>
@endunless

<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 mb-6">
    @php $in = $today->first(); @endphp
    <x-stat label="حضور اليوم" :value="$in?->check_in_at?->format('H:i') ?? '—'" icon="clock" :hint="$in ? ($in->check_out_at ? 'انصراف ' . $in->check_out_at->format('H:i') : 'لم تسجل الانصراف') : 'لم تسجل الحضور'" />
    <x-stat label="المهام المفتوحة" :value="$openTasks" icon="list-todo" :href="route('tasks.index')" />
    <x-stat label="المهام المتأخرة" :value="$overdue" icon="alert" :tone="$overdue ? 'destructive' : null" :href="route('tasks.index', ['filter' => 'overdue'])" />
    <x-stat label="رصيد الإجازات" :value="$balance->remaining() . ' يوم'" icon="plane" :hint="'من ' . $balance->total_days . ' يوم'" :href="route('requests.index', 'leave')" />
</div>

<div class="grid gap-6 lg:grid-cols-3">
    <div class="card lg:col-span-2">
        <div class="card-header"><div class="card-title">مهامي الحالية</div><div class="card-description">مرتبة حسب تاريخ التسليم</div></div>
        <div class="card-content">
            @forelse ($tasks as $t)
                <a href="{{ route('tasks.show', $t) }}" class="flex items-center gap-3 py-3 border-b last:border-0 hover:bg-muted/50 -mx-2 px-2 rounded-md">
                    <div class="flex-1 min-w-0">
                        <p class="font-medium truncate">{{ $t->title }}</p>
                        <p class="text-xs text-muted-foreground">{{ $t->due_date ? 'التسليم ' . $t->due_date->format('Y-m-d') : 'بدون موعد' }} @if($t->isOverdue())<span class="text-destructive">· متأخرة</span>@endif</p>
                    </div>
                    <x-status :value="$t->priority" kind="priority" />
                    <div class="w-24 hidden sm:block"><x-progress :value="$t->progress" /></div>
                </a>
            @empty
                <x-empty title="لا توجد مهام مفتوحة" icon="check" />
            @endforelse
        </div>
    </div>
    <div class="card">
        <div class="card-header"><div class="card-title">أدائي هذا الشهر</div><div class="card-description">{{ now()->translatedFormat('F Y') }}</div></div>
        <div class="card-content grid gap-4">
            <div class="flex items-end gap-2"><span class="text-4xl font-semibold tabular-nums">{{ $performance['total'] }}</span><span class="text-muted-foreground mb-1">/ 100</span>
                <span class="badge badge-{{ $performance['level'][1] }} ms-auto">{{ $performance['level'][0] }}</span></div>
            @foreach ([['المهام (50%)', 'tasks'], ['الاستمرارية (30%)', 'continuity'], ['الجودة (20%)', 'quality']] as [$l, $k])
                <div class="grid gap-1.5"><div class="flex justify-between text-sm"><span>{{ $l }}</span><span class="tabular-nums text-muted-foreground">{{ $performance[$k] }}</span></div><x-progress :value="$performance[$k]" /></div>
            @endforeach
            <a href="{{ route('performance') }}" class="btn btn-outline btn-sm">التفاصيل</a>
        </div>
    </div>
</div>
@endsection
