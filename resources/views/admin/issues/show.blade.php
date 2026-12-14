{{-- تفاصيل مشكلة + سجل المتابعة + إضافة تحديث وتغيير الحالة --}}
@extends('layouts.app')
@section('title', 'تفاصيل المشكلة')
@section('content')
<x-page-header title="تفاصيل المشكلة" :description="$issue->user->name . ' · ' . $issue->created_at->format('Y-m-d H:i')">
    <a href="{{ route('admin.issues.index') }}" class="btn btn-outline"><x-icon name="chevron-left" /> رجوع</a>
    @if ($issue->daily_update_id)<a href="{{ route('admin.updates.show', $issue->daily_update_id) }}" class="btn btn-outline"><x-icon name="file-text" /> التحديث اليومي</a>@endif
</x-page-header>
<div class="grid gap-6 lg:grid-cols-3">
    <div class="card lg:col-span-2 content-start">
        <div class="card-content grid gap-4 text-sm">
            <div class="flex flex-wrap gap-2"><x-status :value="$issue->severity" kind="priority" /><x-status :value="$issue->status" kind="issue" />@if($issue->needs_help)<span class="badge badge-warning">يحتاج مساعدة</span>@endif</div>
            <div><p class="font-medium mb-1">الوصف</p><p class="whitespace-pre-line text-muted-foreground">{{ $issue->description }}</p></div>
            <div><p class="font-medium mb-1">التأثير على العمل</p><p class="text-muted-foreground">{{ $issue->impact ?: '—' }}</p></div>
            @if ($issue->needs_help)<div><p class="font-medium mb-1">المساعدة المطلوبة</p><p class="text-muted-foreground">{{ $issue->help_details }}</p></div>@endif
            @if ($issue->dailyUpdate)<x-attachments :items="$issue->dailyUpdate->attachments" />@endif
        </div>
    </div>
    <div class="card content-start">
        <div class="card-header"><div class="card-title">سجل المتابعة</div></div>
        <div class="card-content grid gap-4">
            <form method="POST" action="{{ route('admin.issues.log', $issue) }}" class="grid gap-2">@csrf
                <textarea name="note" class="textarea min-h-16" placeholder="إجراء أو ملاحظة..." required></textarea>
                <div class="flex gap-2"><select name="status" class="input">@foreach (['open' => 'مفتوحة', 'in_progress' => 'قيد المعالجة', 'resolved' => 'محلولة'] as $k => $l)<option value="{{ $k }}" @selected($issue->status === $k)>{{ $l }}</option>@endforeach</select><button class="btn btn-default">حفظ</button></div>
            </form>
            <ol class="relative border-s ms-2 grid gap-4">
                @foreach ($issue->logs as $l)
                    <li class="ms-4 text-sm"><span class="absolute -start-1.5 mt-1.5 size-3 rounded-full border bg-background"></span>
                        <p><span class="font-medium">{{ $l->user?->name }}</span> @if($l->status)<x-status :value="$l->status" kind="issue" />@endif</p>
                        <p class="text-muted-foreground whitespace-pre-line">{{ $l->note }}</p>
                        <p class="text-xs text-muted-foreground">{{ $l->created_at->format('Y-m-d H:i') }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </div>
</div>
@endsection
