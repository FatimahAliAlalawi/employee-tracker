{{-- المهام المرسلة: بانتظار المراجعة + آخر تحديثات الموظفين على المهام --}}
@extends('layouts.app')
@section('title', 'المهام المرسلة')
@section('content')
<x-page-header title="المهام المرسلة" description="أعمال أرسلها الموظفون للمراجعة وتحديثاتهم على المهام" />
<div class="grid gap-6 lg:grid-cols-2">
    <div class="card">
        <div class="card-header"><div class="card-title">بانتظار المراجعة ({{ $review->count() }})</div></div>
        <div class="card-content grid gap-3">
            @forelse ($review as $t)
                <div class="rounded-lg border p-4 grid gap-3">
                    <div class="flex items-start justify-between gap-2"><a href="{{ route('admin.tasks.show', $t) }}" class="font-medium hover:underline">{{ $t->title }}</a><x-status :value="$t->priority" kind="priority" /></div>
                    <p class="text-xs text-muted-foreground">{{ $t->owner?->name }} · أُرسلت {{ $t->updated_at->diffForHumans() }}</p>
                    <div class="flex gap-2">
                        <form method="POST" action="{{ route('tasks.status', $t) }}">@csrf<input type="hidden" name="status" value="done"><button class="btn btn-default btn-sm"><x-icon name="check" /> اعتماد كمكتملة</button></form>
                        <form method="POST" action="{{ route('tasks.status', $t) }}">@csrf<input type="hidden" name="status" value="in_progress"><button class="btn btn-outline btn-sm">إعادة للتنفيذ</button></form>
                        <a href="{{ route('admin.tasks.show', $t) }}" class="btn btn-ghost btn-sm">التفاصيل</a>
                    </div>
                </div>
            @empty
                <x-empty title="لا توجد مهام بانتظار المراجعة" icon="check" />
            @endforelse
        </div>
    </div>
    <div class="card">
        <div class="card-header"><div class="card-title">آخر تحديثات الموظفين</div></div>
        <div class="card-content grid gap-3">
            @forelse ($recentComments as $c)
                <a href="{{ route('admin.tasks.show', $c->task_id) }}" class="flex gap-3 rounded-md p-2 -mx-2 hover:bg-accent">
                    <x-avatar :user="$c->user" />
                    <div class="grid gap-0.5 min-w-0"><p class="text-sm"><span class="font-medium">{{ $c->user->name }}</span> <span class="text-muted-foreground">على</span> {{ $c->task->title }}</p><p class="text-sm text-muted-foreground line-clamp-2">{{ $c->body }}</p><p class="text-xs text-muted-foreground">{{ $c->created_at->diffForHumans() }}</p></div>
                </a>
            @empty
                <x-empty title="لا توجد تحديثات" />
            @endforelse
        </div>
    </div>
</div>
@endsection
