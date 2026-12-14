{{-- التحديثات اليومية (الإدارة): تحديثات يوم محدد + من لم يرسل --}}
@extends('layouts.app')
@section('title', 'التحديثات اليومية')
@section('content')
<x-page-header title="التحديثات اليومية" :description="$date->translatedFormat('l j F Y')">
    <form class="flex gap-2"><input type="date" name="date" value="{{ $date->toDateString() }}" class="input w-44" onchange="this.form.submit()">
        <label class="label font-normal btn btn-outline"><input type="checkbox" name="problems" value="1" class="checkbox" @checked(request('problems')) onchange="this.form.submit()"> فقط مع مشكلات</label></form>
</x-page-header>
<div class="grid gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 grid gap-4 content-start">
        @forelse ($updates as $u)
            <a href="{{ route('admin.updates.show', $u) }}" class="card gap-3 hover:shadow-md transition">
                <div class="px-6 flex items-center gap-3"><x-avatar :user="$u->user" /><div class="flex-1"><p class="font-medium">{{ $u->user->name }}</p><p class="text-xs text-muted-foreground">{{ $u->user->department?->name }} · {{ $u->created_at->format('H:i') }}</p></div>
                    @if ($u->has_problem)<x-status :value="$u->issue?->severity ?? 'medium'" kind="priority" />@endif
                    @if ($u->status === 'reviewed')<span class="badge badge-success">تمت المراجعة</span>@endif</div>
                <div class="px-6 grid gap-2 text-sm">
                    <p class="line-clamp-3 whitespace-pre-line">{{ $u->achievements }}</p>
                    @if ($u->tomorrow_plan)<p class="text-muted-foreground line-clamp-1">الغد: {{ $u->tomorrow_plan }}</p>@endif
                    <div class="flex gap-3 text-xs text-muted-foreground">@if($u->attachments_count)<span class="inline-flex items-center gap-1"><x-icon name="paperclip" class="size-3" /> {{ $u->attachments_count }}</span>@endif @if($u->comments_count)<span class="inline-flex items-center gap-1"><x-icon name="message" class="size-3" /> {{ $u->comments_count }}</span>@endif</div>
                </div>
            </a>
        @empty
            <div class="card"><x-empty title="لا توجد تحديثات لهذا اليوم" icon="file-text" /></div>
        @endforelse
    </div>
    <div class="card content-start">
        <div class="card-header"><div class="card-title">لم يرسلوا ({{ $missing->count() }})</div></div>
        <div class="card-content grid gap-2">
            @forelse ($missing as $m)<div class="flex items-center gap-2 text-sm"><x-avatar :user="$m" size="size-7" />{{ $m->name }}</div>@empty<p class="muted">الجميع أرسلوا ✓</p>@endforelse
        </div>
    </div>
</div>
@endsection
