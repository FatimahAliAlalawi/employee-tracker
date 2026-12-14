{{--
    تفاصيل المهمة — مشتركة بين الموظف والإدارة.
    $admin = true عند العرض من لوحة الإدارة (Admin\TaskController@show) فيظهر قسم إدارة الفريق والتعديل.
    الأقسام: التفاصيل، قائمة التحقق، التعليقات، المرفقات، سجل التغييرات، طلبات المساعدة، الفريق.
--}}
@extends('layouts.app')
@section('title', $task->title)
@section('content')
@php $admin = $admin ?? false; @endphp
<x-page-header :title="$task->title" :description="($task->project ? 'المشروع: ' . $task->project->name . ' · ' : '') . 'أنشأها ' . ($task->creator?->name ?? '—')">
    <a href="{{ $admin ? route('admin.tasks.index') : route('tasks.index') }}" class="btn btn-outline"><x-icon name="chevron-left" /> رجوع</a>
    @unless ($admin)
        @if ($task->is_shared)<a href="{{ route('help.index', ['task' => $task->id]) }}" class="btn btn-outline"><x-icon name="hand" /> طلب مساعدة</a>@endif
    @else
        <x-dialog title="تعديل المهمة" width="max-w-xl">
            <x-slot:trigger><button type="button" class="btn btn-default"><x-icon name="pencil" /> تعديل</button></x-slot:trigger>
            <form method="POST" action="{{ route('admin.tasks.update', $task) }}" class="grid gap-4">@csrf @method('PUT')
                <x-field label="العنوان"><input name="title" class="input" value="{{ $task->title }}" required></x-field>
                <x-field label="الوصف"><textarea name="description" class="textarea min-h-24">{{ $task->description }}</textarea></x-field>
                <div class="grid grid-cols-2 gap-3">
                    <x-field label="الأولوية"><select name="priority" class="input">@foreach (\App\Models\Task::PRIORITIES as $k => $l)<option value="{{ $k }}" @selected($task->priority === $k)>{{ $l }}</option>@endforeach</select></x-field>
                    <x-field label="الحالة"><select name="status" class="input">@foreach (\App\Models\Task::STATUSES as $k => $l)<option value="{{ $k }}" @selected($task->status === $k)>{{ $l }}</option>@endforeach</select></x-field>
                    <x-field label="البداية"><input type="date" name="start_date" class="input" value="{{ $task->start_date?->toDateString() }}"></x-field>
                    <x-field label="التسليم"><input type="date" name="due_date" class="input" value="{{ $task->due_date?->toDateString() }}"></x-field>
                </div>
                <x-field label="المشروع"><select name="project_id" class="input"><option value="">— بدون —</option>@foreach ($projects ?? [] as $p)<option value="{{ $p->id }}" @selected($task->project_id === $p->id)>{{ $p->name }}</option>@endforeach</select></x-field>
                <button class="btn btn-default">حفظ</button>
            </form>
            <form method="POST" action="{{ route('admin.tasks.destroy', $task) }}" onsubmit="return confirm('حذف المهمة نهائياً مع تعليقاتها وسجلها؟')" class="border-t pt-4">@csrf @method('DELETE')<button class="btn btn-ghost text-destructive w-full"><x-icon name="trash" /> حذف المهمة</button></form>
        </x-dialog>
    @endunless
</x-page-header>

<div class="grid gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 grid gap-6 content-start">
        <div class="card">
            <div class="card-content grid gap-5">
                <div class="flex flex-wrap gap-2"><x-status :value="$task->status" /><x-status :value="$task->priority" kind="priority" />@if($task->isOverdue())<span class="badge badge-destructive">متأخرة</span>@endif @if($task->is_shared)<span class="badge badge-outline">مهمة مشتركة</span>@endif</div>
                <p class="text-sm whitespace-pre-line text-muted-foreground">{{ $task->description ?: 'لا يوجد وصف' }}</p>
                <div class="grid sm:grid-cols-3 gap-4 text-sm">
                    <div><p class="muted">البداية</p><p class="tabular-nums">{{ $task->start_date?->format('Y-m-d') ?? '—' }}</p></div>
                    <div><p class="muted">التسليم</p><p class="tabular-nums">{{ $task->due_date?->format('Y-m-d') ?? '—' }}</p></div>
                    <div><p class="muted">المسؤول</p><p>{{ $task->owner?->name ?? '—' }}</p></div>
                </div>
                {{-- تحديث الحالة والنسبة --}}
                <form method="POST" action="{{ route('tasks.status', $task) }}" class="grid sm:grid-cols-[1fr_1fr_auto] gap-3 items-end border-t pt-5" x-data="{ p: {{ $task->progress }} }">@csrf
                    <x-field label="الحالة">
                        <select name="status" class="input">@foreach (\App\Models\Task::STATUSES as $k => $l)<option value="{{ $k }}" @selected($task->status === $k)>{{ $l }}</option>@endforeach</select>
                    </x-field>
                    <x-field label="نسبة الإنجاز">
                        <div class="flex items-center gap-3 h-9"><input type="range" name="progress" min="0" max="100" step="5" x-model="p" class="flex-1 accent-primary"><span class="tabular-nums text-sm w-10" x-text="p + '%'"></span></div>
                    </x-field>
                    <button class="btn btn-default">حفظ</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><div class="card-title">قائمة التحقق</div></div>
            <div class="card-content grid gap-2">
                @foreach ($task->checklist as $item)
                    <form method="POST" action="{{ route('tasks.checklist.toggle', [$task, $item]) }}">@csrf
                        <button class="flex items-center gap-2 text-sm w-full text-start rounded-md px-2 py-1.5 hover:bg-accent">
                            <span class="size-4 rounded-[4px] border flex items-center justify-center {{ $item->is_done ? 'bg-primary border-primary text-primary-foreground' : '' }}">@if($item->is_done)<x-icon name="check" class="size-3" />@endif</span>
                            <span class="{{ $item->is_done ? 'line-through text-muted-foreground' : '' }}">{{ $item->title }}</span>
                        </button>
                    </form>
                @endforeach
                <form method="POST" action="{{ route('tasks.checklist.add', $task) }}" class="flex gap-2 mt-1">@csrf
                    <input name="title" class="input" placeholder="إضافة بند..." required><button class="btn btn-outline btn-icon"><x-icon name="plus" /></button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><div class="card-title">التعليقات والتحديثات</div></div>
            <div class="card-content grid gap-4">
                <form method="POST" action="{{ route('tasks.comment', $task) }}" class="grid gap-2">@csrf
                    <textarea name="body" class="textarea min-h-16" placeholder="اكتب تعليقاً أو تحديثاً..." required></textarea>
                    <button class="btn btn-default btn-sm justify-self-end">إضافة تعليق</button>
                </form>
                @forelse ($task->comments as $c)
                    <div class="flex gap-3"><x-avatar :user="$c->user" />
                        <div class="grid gap-1"><p class="text-sm"><span class="font-medium">{{ $c->user?->name }}</span> @if($c->user?->isAdmin())<span class="badge badge-secondary">الإدارة</span>@endif <span class="text-xs text-muted-foreground">{{ $c->created_at->diffForHumans() }}</span></p><p class="text-sm whitespace-pre-line">{{ $c->body }}</p></div>
                    </div>
                @empty
                    <p class="muted">لا توجد تعليقات</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="grid gap-6 content-start">
        <div class="card">
            <div class="card-header"><div class="card-title">الفريق</div></div>
            <div class="card-content grid gap-3">
                @foreach ($task->members as $m)
                    <div class="flex items-center gap-2"><x-avatar :user="$m" /><span class="text-sm flex-1">{{ $m->name }}</span>
                        @if ($m->pivot->role === 'owner')<span class="badge badge-default">المسؤول</span>@endif
                        @if ($admin && $m->pivot->role !== 'owner')
                            <form method="POST" action="{{ route('admin.tasks.members.remove', [$task, $m]) }}">@csrf @method('DELETE')<button class="btn btn-ghost btn-icon size-7" title="إزالة"><x-icon name="x" /></button></form>
                        @endif
                    </div>
                @endforeach
                @if ($admin)
                    @php $others = \App\Models\User::where('is_active', true)->whereNotIn('id', $task->members->pluck('id'))->orderBy('name')->get(); @endphp
                    <form method="POST" action="{{ route('admin.tasks.members.add', $task) }}" class="flex gap-2 border-t pt-3">@csrf
                        <select name="user_id" class="input">@foreach ($others as $o)<option value="{{ $o->id }}">{{ $o->name }}</option>@endforeach</select>
                        <button class="btn btn-outline btn-sm">إضافة</button>
                    </form>
                    <form method="POST" action="{{ route('admin.tasks.transfer', $task) }}" class="flex gap-2">@csrf
                        <select name="user_id" class="input">@foreach (\App\Models\User::where('is_active', true)->orderBy('name')->get() as $o)<option value="{{ $o->id }}" @selected($o->id === $task->owner_id)>{{ $o->name }}</option>@endforeach</select>
                        <button class="btn btn-outline btn-sm">تحويل المسؤولية</button>
                    </form>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header"><div class="card-title">المرفقات</div></div>
            <div class="card-content grid gap-3">
                <x-attachments :items="$task->attachments" />
                <form method="POST" action="{{ route('tasks.attach', $task) }}" enctype="multipart/form-data" class="grid gap-2">@csrf
                    <input type="file" name="files[]" multiple class="input h-auto py-1.5" required>
                    <button class="btn btn-outline btn-sm">رفع</button>
                </form>
            </div>
        </div>

        @if ($task->helpRequests->count())
        <div class="card">
            <div class="card-header"><div class="card-title">طلبات المساعدة</div></div>
            <div class="card-content grid gap-3 text-sm">
                @foreach ($task->helpRequests as $h)
                    <div class="rounded-md border p-3 grid gap-1"><div class="flex justify-between"><span>{{ $h->from->name }} ← {{ $h->to->name }}</span><x-status :value="$h->status" kind="request" /></div><span class="text-muted-foreground">{{ \App\Models\HelpRequest::TYPES[$h->type] }}</span></div>
                @endforeach
            </div>
        </div>
        @endif

        <div class="card">
            <div class="card-header"><div class="card-title">سجل التغييرات</div></div>
            <div class="card-content">
                <ol class="relative border-s ms-2 grid gap-4">
                    @forelse ($task->history->take(20) as $h)
                        @php
                            $fields = ['status' => 'الحالة', 'progress' => 'النسبة', 'owner_id' => 'المسؤول', 'priority' => 'الأولوية', 'due_date' => 'التسليم', 'title' => 'العنوان'];
                            $fmt = fn ($f, $v) => match ($f) { 'status' => \App\Models\Task::STATUSES[$v] ?? $v, 'priority' => \App\Models\Task::PRIORITIES[$v] ?? $v, 'owner_id' => \App\Models\User::find($v)?->name ?? $v, 'progress' => $v . '%', default => $v };
                        @endphp
                        <li class="ms-4 text-sm"><span class="absolute -start-1.5 mt-1.5 size-3 rounded-full border bg-background"></span>
                            <p><span class="font-medium">{{ $h->user?->name }}</span> غيّر {{ $fields[$h->field] ?? $h->field }}: <span class="text-muted-foreground">{{ $fmt($h->field, $h->old_value) ?? '—' }}</span> ← {{ $fmt($h->field, $h->new_value) }}</p>
                            <p class="text-xs text-muted-foreground">{{ $h->created_at->format('Y-m-d H:i') }}</p>
                        </li>
                    @empty
                        <li class="ms-4 muted">لا توجد تغييرات</li>
                    @endforelse
                </ol>
            </div>
        </div>
    </div>
</div>
@endsection
