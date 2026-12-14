{{-- تفاصيل تحديث يومي — تُستخدم للموظف وللإدارة (الإدارة ترى نموذج إضافة رد). $update من الكنترولر --}}
@extends('layouts.app')
@section('title', 'تحديث ' . $update->date->format('Y-m-d'))
@section('content')
<x-page-header :title="'تحديث ' . $update->date->translatedFormat('l j F Y')" :description="$update->user->name . ' · أرسل ' . $update->created_at->format('H:i')">
    <a href="{{ request()->routeIs('admin.*') ? route('admin.updates.index') : route('updates.index') }}" class="btn btn-outline"><x-icon name="chevron-left" /> رجوع</a>
</x-page-header>

<div class="grid gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 grid gap-6 content-start">
        <div class="card">
            <div class="card-content grid gap-5">
                @foreach ([['الإنجازات', 'achievements'], ['العمل الحالي', 'current_work'], ['خطة الغد', 'tomorrow_plan']] as [$l, $k])
                    <div><p class="text-sm font-medium mb-1">{{ $l }}</p><p class="text-sm text-muted-foreground whitespace-pre-line">{{ $update->$k ?: '—' }}</p></div>
                @endforeach
                <x-attachments :items="$update->attachments" />
            </div>
        </div>
        @if ($update->issue)
            <div class="card border-destructive/30">
                <div class="card-header"><div class="card-title flex items-center gap-2"><x-icon name="alert" class="text-destructive" /> المشكلة المسجلة</div></div>
                <div class="card-content grid gap-3 text-sm">
                    <p class="whitespace-pre-line">{{ $update->issue->description }}</p>
                    <div class="flex flex-wrap gap-2"><x-status :value="$update->issue->severity" kind="priority" /><x-status :value="$update->issue->status" kind="issue" />@if($update->issue->needs_help)<span class="badge badge-warning">يحتاج مساعدة</span>@endif</div>
                    @if ($update->issue->impact)<p><span class="font-medium">التأثير:</span> {{ $update->issue->impact }}</p>@endif
                    @if ($update->issue->help_details)<p><span class="font-medium">المساعدة المطلوبة:</span> {{ $update->issue->help_details }}</p>@endif
                </div>
            </div>
        @endif
    </div>

    <div class="card content-start">
        <div class="card-header"><div class="card-title">ردود الإدارة</div></div>
        <div class="card-content grid gap-4">
            @forelse ($update->comments as $c)
                <div class="flex gap-3"><x-avatar :user="$c->user" />
                    <div class="grid gap-1"><p class="text-sm"><span class="font-medium">{{ $c->user?->name }}</span> <span class="text-xs text-muted-foreground">{{ $c->created_at->diffForHumans() }}</span></p><p class="text-sm whitespace-pre-line">{{ $c->body }}</p></div>
                </div>
            @empty
                <p class="muted">لا توجد ردود بعد</p>
            @endforelse
            @if (auth()->user()->isAdmin())
                <form method="POST" action="{{ route('admin.updates.comment', $update) }}" class="grid gap-2 border-t pt-4">@csrf
                    <textarea name="body" class="textarea" placeholder="اكتب رداً أو ملاحظة للموظف..." required></textarea>
                    <button class="btn btn-default btn-sm justify-self-end">إرسال الرد</button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
