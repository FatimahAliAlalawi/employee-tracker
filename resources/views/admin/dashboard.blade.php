{{-- لوحة القيادة. البيانات من Admin\DashboardController@index --}}
@extends('layouts.app')
@section('title', 'لوحة القيادة')
@section('content')
<x-page-header title="لوحة القيادة" :description="now()->translatedFormat('l j F Y') . ' · ملخص سير العمل اليوم'">
    <a href="{{ route('admin.tasks.create') }}" class="btn btn-default"><x-icon name="plus" /> مهمة جديدة</a>
    <a href="{{ route('admin.reports.index') }}" class="btn btn-outline"><x-icon name="chart" /> التقارير</a>
</x-page-header>

<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 mb-4">
    <x-stat label="الحاضرون اليوم" :value="$presentCount . ' / ' . $employeesCount" icon="users" :hint="$lateCount . ' متأخر'" :href="route('admin.attendance.index')" />
    <x-stat label="المهام المفتوحة" :value="$openTasks" icon="list-todo" :hint="$reviewTasks . ' بانتظار المراجعة'" :href="route('admin.tasks.index')" />
    <x-stat label="المهام المتأخرة" :value="$overdueTasks" icon="alert" :tone="$overdueTasks ? 'destructive' : null" :href="route('admin.tasks.index', ['overdue' => 1])" />
    <x-stat label="المشكلات المفتوحة" :value="$openIssuesCount" icon="activity" :tone="$openIssuesCount ? 'destructive' : null" :href="route('admin.issues.index')" />
</div>
<div class="grid gap-4 sm:grid-cols-3 mb-6">
    <x-stat label="التحديثات اليومية" :value="$updatesToday . ' / ' . $employeesCount" icon="file-text" :href="route('admin.updates.index')" />
    <x-stat label="طلبات معلقة" :value="$pendingRequests" icon="inbox" :href="route('admin.requests.index', 'leave')" />
    <x-stat label="الغائبون" :value="$absent->count()" icon="user" :hint="trim($absent->take(3)->pluck('name')->join('، ') . ($onLeaveCount ? ' · في إجازة: ' . $onLeaveCount : ''), ' ·')" />
</div>

<div class="grid gap-6 lg:grid-cols-3">
    {{-- حالة المهام --}}
    <div class="card">
        <div class="card-header"><div class="card-title">حالة المهام</div></div>
        <div class="card-content grid gap-4">
            @php $total = max(1, $statusCounts->sum()); $colors = ['todo' => 'bg-muted-foreground/40', 'in_progress' => 'bg-info', 'review' => 'bg-warning', 'done' => 'bg-success']; @endphp
            <div class="flex h-3 w-full overflow-hidden rounded-full bg-muted">
                @foreach (\App\Models\Task::STATUSES as $k => $l)<span class="{{ $colors[$k] }}" style="width: {{ ($statusCounts[$k] ?? 0) / $total * 100 }}%"></span>@endforeach
            </div>
            @foreach (\App\Models\Task::STATUSES as $k => $l)
                <a href="{{ route('admin.tasks.index', ['status' => $k]) }}" class="flex items-center gap-2 text-sm hover:underline"><span class="size-2.5 rounded-full {{ $colors[$k] }}"></span>{{ $l }}<span class="ms-auto tabular-nums">{{ $statusCounts[$k] ?? 0 }}</span></a>
            @endforeach
        </div>
    </div>

    {{-- ما يحدث الآن --}}
    <div class="card">
        <div class="card-header"><div class="card-title">يعملون الآن</div><div class="card-description">سجلوا حضوراً ولم ينصرفوا</div></div>
        <div class="card-content grid gap-3 max-h-80 overflow-y-auto">
            @forelse ($workingNow as $r)
                <div class="flex items-center gap-2"><x-avatar :user="$r->user" /><span class="text-sm flex-1">{{ $r->user->name }}</span><span class="text-xs text-muted-foreground tabular-nums">منذ {{ $r->check_in_at->format('H:i') }}</span><x-status :value="$r->status" kind="attendance" /></div>
            @empty
                <x-empty title="لا يوجد أحد حالياً" icon="clock" />
            @endforelse
        </div>
    </div>

    {{-- المشكلات --}}
    <div class="card">
        <div class="card-header"><div class="card-title">المشكلات المسجلة</div></div>
        <div class="card-content grid gap-2">
            @forelse ($openIssues as $i)
                <a href="{{ route('admin.issues.show', $i) }}" class="flex items-start gap-2 rounded-md p-2 -mx-2 hover:bg-accent">
                    <x-status :value="$i->severity" kind="priority" />
                    {{-- flex-1 + min-w-0 ضروريان حتى يعمل truncate داخل flex ولا يخرج النص عن البطاقة --}}
                    <div class="min-w-0 flex-1"><p class="text-sm truncate">{{ $i->description }}</p><p class="text-xs text-muted-foreground">{{ $i->user->name }} · {{ $i->created_at->diffForHumans() }}</p></div>
                </a>
            @empty
                <x-empty title="لا توجد مشكلات مفتوحة" icon="check" />
            @endforelse
        </div>
    </div>

    {{-- المتأخرة --}}
    <div class="card">
        <div class="card-header"><div class="card-title">مهام متأخرة</div></div>
        <div class="card-content grid gap-2">
            @forelse ($overdueList as $t)
                <a href="{{ route('admin.tasks.show', $t) }}" class="flex items-center gap-2 rounded-md p-2 -mx-2 hover:bg-accent">
                    <div class="min-w-0 flex-1"><p class="text-sm truncate">{{ $t->title }}</p><p class="text-xs text-muted-foreground">{{ $t->owner?->name }}</p></div>
                    <span class="text-xs text-destructive tabular-nums">{{ $t->due_date->format('m-d') }}</span>
                </a>
            @empty
                <x-empty title="لا توجد مهام متأخرة" icon="check" />
            @endforelse
        </div>
    </div>

    {{-- لم يرسلوا التحديث --}}
    <div class="card">
        <div class="card-header"><div class="card-title">لم يرسلوا التحديث اليومي</div></div>
        <div class="card-content flex flex-wrap gap-2">
            @forelse ($missingUpdates as $u)<span class="badge badge-outline">{{ $u->name }}</span>@empty<p class="muted">الجميع أرسلوا ✓</p>@endforelse
        </div>
    </div>

    {{-- Timeline --}}
    <div class="card">
        <div class="card-header"><div class="card-title">أحداث اليوم</div></div>
        <div class="card-content max-h-96 overflow-y-auto">
            <ol class="relative border-s ms-2 grid gap-4">
                @forelse ($timeline as $e)
                    <li class="ms-4 text-sm"><span class="absolute -start-1.5 mt-1.5 size-3 rounded-full border bg-background"></span>
                        <p><span class="font-medium">{{ $e->user?->name ?? 'النظام' }}</span> — {{ $e->description }}</p>
                        <p class="text-xs text-muted-foreground tabular-nums">{{ $e->created_at->format('H:i') }}</p>
                    </li>
                @empty
                    <li class="ms-4 muted">لا توجد أحداث بعد</li>
                @endforelse
            </ol>
        </div>
    </div>
</div>
@endsection
