{{-- طلب المساعدة والتعاون. البيانات من Employee\HelpRequestController@index --}}
@extends('layouts.app')
@section('title', 'طلب المساعدة')
@section('content')
<x-page-header title="طلب المساعدة والتعاون" description="اطلب المساعدة من زميل على مهمة مشتركة أو سلّمه الدور">
    <x-dialog title="طلب مساعدة جديد" description="سيصل إشعار للموظف المختار">
        <x-slot:trigger><button type="button" class="btn btn-default"><x-icon name="plus" /> طلب جديد</button></x-slot:trigger>
        <form method="POST" action="{{ route('help.store') }}" enctype="multipart/form-data" class="grid gap-4">@csrf
            <x-field label="المهمة" name="task_id">
                <select name="task_id" class="input" required>@foreach ($tasks as $t)<option value="{{ $t->id }}" @selected($selectedTask == $t->id)>{{ $t->title }}</option>@endforeach</select>
            </x-field>
            <x-field label="الموظف المطلوب منه المساعدة" name="to_user_id">
                <select name="to_user_id" class="input" required>@foreach ($colleagues as $c)<option value="{{ $c->id }}">{{ $c->name }} — {{ $c->department?->name }}</option>@endforeach</select>
            </x-field>
            <x-field label="نوع المساعدة" name="type">
                <select name="type" class="input">@foreach (\App\Models\HelpRequest::TYPES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
            </x-field>
            <x-field label="تفاصيل الطلب" name="details"><textarea name="details" class="textarea" required></textarea></x-field>
            <x-field label="ملف مرفق (اختياري)" name="file"><input type="file" name="file" class="input h-auto py-1.5"></x-field>
            <button class="btn btn-default">إرسال الطلب</button>
        </form>
    </x-dialog>
</x-page-header>

<div class="grid gap-6 lg:grid-cols-2">
    <div class="card">
        <div class="card-header"><div class="card-title">الطلبات الواردة إليّ</div></div>
        <div class="card-content grid gap-3">
            @forelse ($received as $h)
                <div class="rounded-lg border p-4 grid gap-2">
                    <div class="flex items-center justify-between gap-2"><span class="font-medium text-sm">{{ $h->from->name }}</span><x-status :value="$h->status" kind="request" /></div>
                    <p class="text-sm"><span class="badge badge-outline">{{ \App\Models\HelpRequest::TYPES[$h->type] }}</span> <a class="underline" href="{{ route('tasks.show', $h->task) }}">{{ $h->task->title }}</a></p>
                    <p class="text-sm text-muted-foreground whitespace-pre-line">{{ $h->details }}</p>
                    <x-attachments :items="$h->attachments" />
                    @if ($h->response)<p class="text-sm border-s-2 ps-2">ردّك: {{ $h->response }}</p>@endif
                    @if (in_array($h->status, ['pending', 'accepted']))
                        <form method="POST" action="{{ route('help.respond', $h) }}" class="grid gap-2 border-t pt-3">@csrf
                            <input name="response" class="input" placeholder="رد مختصر (اختياري)">
                            <div class="flex gap-2">
                                @if ($h->status === 'pending')
                                    <button name="status" value="accepted" class="btn btn-default btn-sm">{{ $h->type === 'handover' ? 'قبول استلام المهمة' : 'قبول' }}</button>
                                    <button name="status" value="rejected" class="btn btn-outline btn-sm">رفض</button>
                                @else
                                    <button name="status" value="done" class="btn btn-default btn-sm">تم تقديم المساعدة</button>
                                @endif
                            </div>
                        </form>
                    @endif
                    <p class="text-xs text-muted-foreground">{{ $h->created_at->diffForHumans() }}</p>
                </div>
            @empty
                <x-empty title="لا توجد طلبات واردة" icon="hand" />
            @endforelse
        </div>
    </div>
    <div class="card">
        <div class="card-header"><div class="card-title">طلباتي المرسلة</div></div>
        <div class="card-content grid gap-3">
            @forelse ($sent as $h)
                <div class="rounded-lg border p-4 grid gap-2">
                    <div class="flex items-center justify-between gap-2"><span class="font-medium text-sm">إلى: {{ $h->to->name }}</span><x-status :value="$h->status" kind="request" /></div>
                    <p class="text-sm"><span class="badge badge-outline">{{ \App\Models\HelpRequest::TYPES[$h->type] }}</span> {{ $h->task->title }}</p>
                    <p class="text-sm text-muted-foreground">{{ $h->details }}</p>
                    @if ($h->response)<p class="text-sm border-s-2 ps-2">الرد: {{ $h->response }}</p>@endif
                    <p class="text-xs text-muted-foreground">{{ $h->created_at->diffForHumans() }}</p>
                </div>
            @empty
                <x-empty title="لم ترسل أي طلب" icon="hand" />
            @endforelse
        </div>
    </div>
</div>
@endsection
