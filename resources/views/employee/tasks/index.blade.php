{{--
    المهام الأسبوعية للموظف: عرض القائمة أو لوحة Kanban.
    Kanban: السحب والإفلات عبر مكوّن Alpine "kanban" (resources/js/app.js) ويرسل POST إلى tasks.status.
    ملاحظة: الموظف إذا سحب إلى "مكتملة" يتحول تلقائياً إلى "بانتظار المراجعة" (قاعدة في TaskController@status).
--}}
@extends('layouts.app')
@section('title', 'المهام الأسبوعية')
@section('content')
<x-page-header title="المهام الأسبوعية" description="مهامك الحالية والسابقة غير المكتملة">
    <div class="tabs">
        <a href="{{ request()->fullUrlWithQuery(['view' => 'list']) }}" class="tab {{ $view === 'list' ? 'tab-active' : '' }}"><x-icon name="list" /> قائمة</a>
        <a href="{{ request()->fullUrlWithQuery(['view' => 'kanban', 'filter' => 'all']) }}" class="tab {{ $view === 'kanban' ? 'tab-active' : '' }}"><x-icon name="kanban" /> Kanban</a>
    </div>
</x-page-header>

@if ($view === 'list')
    <div class="tabs mb-4">
        @foreach (['current' => 'الحالية', 'overdue' => 'المتأخرة', 'done' => 'المكتملة', 'all' => 'الكل'] as $k => $l)
            <a href="{{ request()->fullUrlWithQuery(['filter' => $k]) }}" class="tab {{ $filter === $k ? 'tab-active' : '' }}">{{ $l }}</a>
        @endforeach
    </div>
    <div class="card py-0">
        @if ($tasks->count())
        <div class="table-wrap"><table class="table">
            <thead><tr><th>المهمة</th><th>المشروع</th><th>الأولوية</th><th>الحالة</th><th>الإنجاز</th><th>التسليم</th><th>الفريق</th></tr></thead>
            <tbody>
            @foreach ($tasks as $t)
                <tr class="cursor-pointer" onclick="location='{{ route('tasks.show', $t) }}'">
                    <td class="font-medium max-w-72 truncate">{{ $t->title }} @if($t->is_shared)<span class="badge badge-outline ms-1">مشتركة</span>@endif</td>
                    <td class="text-muted-foreground">{{ $t->project?->name ?? '—' }}</td>
                    <td><x-status :value="$t->priority" kind="priority" /></td>
                    <td><x-status :value="$t->status" /></td>
                    <td class="w-32"><div class="flex items-center gap-2"><x-progress :value="$t->progress" /><span class="text-xs tabular-nums w-8">{{ $t->progress }}%</span></div></td>
                    <td class="tabular-nums {{ $t->isOverdue() ? 'text-destructive font-medium' : '' }}">{{ $t->due_date?->format('Y-m-d') ?? '—' }}</td>
                    <td><div class="flex -space-x-2 space-x-reverse">@foreach ($t->members->take(4) as $m)<x-avatar :user="$m" size="size-7" class="ring-2 ring-background" />@endforeach</div></td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        @else
            <x-empty title="لا توجد مهام" icon="list-todo" />
        @endif
    </div>
@else
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4" x-data="kanban('{{ route('tasks.status', '__ID__') }}')">
        @foreach (\App\Models\Task::STATUSES as $status => $label)
            @php $col = $tasks->where('status', $status); @endphp
            <div data-status="{{ $status }}" class="rounded-xl bg-muted/60 p-3 min-h-64 transition" :class="over === '{{ $status }}' && 'ring-2 ring-ring'"
                 @dragover.prevent="over = '{{ $status }}'" @dragleave="over = null" @drop.prevent="drop($event, '{{ $status }}')">
                <div class="flex items-center justify-between mb-3 px-1"><span class="text-sm font-medium">{{ $label }}</span><span class="badge badge-outline">{{ $col->count() }}</span></div>
                <div data-cards class="grid gap-2">
                    @foreach ($col as $t)
                        <a id="task-card-{{ $t->id }}" href="{{ route('tasks.show', $t) }}" draggable="true" @dragstart="start($event, {{ $t->id }})"
                           class="card gap-3 py-3 px-3 shadow-xs hover:shadow-md cursor-grab active:cursor-grabbing">
                            <div class="flex items-start justify-between gap-2"><span class="text-sm font-medium leading-snug">{{ $t->title }}</span><x-status :value="$t->priority" kind="priority" /></div>
                            <x-progress :value="$t->progress" />
                            <div class="flex items-center justify-between text-xs text-muted-foreground">
                                <span class="{{ $t->isOverdue() ? 'text-destructive' : '' }}">{{ $t->due_date?->format('m-d') ?? '' }}</span>
                                <div class="flex -space-x-1.5 space-x-reverse">@foreach ($t->members->take(3) as $m)<x-avatar :user="$m" size="size-6" class="ring-2 ring-card text-[10px]" />@endforeach</div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection
