{{--
    التحديث اليومي: نموذج اليوم + سجل التحديثات السابقة.
    حقول المشكلة تظهر فقط عند اختيار "نعم" (Alpine: hasProblem / needsHelp).
    الإرسال: Employee\DailyUpdateController@store
--}}
@extends('layouts.app')
@section('title', 'التحديث اليومي')
@section('content')
<x-page-header title="التحديث اليومي" description="أرسل ملخص عملك اليوم. يمكنك تعديله حتى نهاية اليوم." />

@php $u = $todayUpdate; $issue = $u?->issue; @endphp
<div class="grid gap-6 lg:grid-cols-3">
    <form method="POST" action="{{ route('updates.store') }}" enctype="multipart/form-data" class="card lg:col-span-2"
          x-data="{ hasProblem: {{ old('has_problem', $u?->has_problem ? 1 : 0) ? 'true' : 'false' }}, needsHelp: {{ old('needs_help', $issue?->needs_help ? 1 : 0) ? 'true' : 'false' }} }">
        @csrf
        <div class="card-header">
            <div class="card-title">تحديث {{ now()->translatedFormat('l j F') }}</div>
            <div class="card-description">@if($u) <span class="badge badge-success">تم الإرسال {{ $u->updated_at->format('H:i') }}</span> يمكنك التعديل وإعادة الإرسال @else لم يتم الإرسال بعد @endif</div>
        </div>
        <div class="card-content grid gap-5">
            <x-field label="الأعمال والإنجازات التي نفذتها اليوم *" name="achievements">
                <textarea name="achievements" class="textarea min-h-28" required>{{ old('achievements', $u?->achievements) }}</textarea>
            </x-field>
            <x-field label="المهام التي تعمل عليها حالياً" name="current_work" :hint="$myTasks->count() ? 'مهامك المفتوحة: ' . $myTasks->take(5)->join('، ') : null">
                <textarea name="current_work" class="textarea">{{ old('current_work', $u?->current_work) }}</textarea>
            </x-field>
            <x-field label="خطة العمل لليوم التالي{{ \App\Tracker\Settings::get('daily_update_require_plan') ? ' *' : '' }}" name="tomorrow_plan">
                <textarea name="tomorrow_plan" class="textarea">{{ old('tomorrow_plan', $u?->tomorrow_plan) }}</textarea>
            </x-field>

            <div class="rounded-lg border p-4 grid gap-4">
                <div class="flex items-center justify-between gap-4">
                    <div><p class="font-medium text-sm">هل واجهت مشكلة اليوم؟</p><p class="muted">سيتم إبلاغ الإدارة تلقائياً</p></div>
                    <input type="hidden" name="has_problem" :value="hasProblem ? 1 : 0">
                    <div class="tabs"><button type="button" class="tab" :class="!hasProblem && 'tab-active'" @click="hasProblem=false">لا</button><button type="button" class="tab" :class="hasProblem && 'tab-active'" @click="hasProblem=true">نعم</button></div>
                </div>
                <div x-show="hasProblem" x-collapse class="grid gap-4">
                    <x-field label="وصف المشكلة *" name="problem_description"><textarea name="problem_description" class="textarea">{{ old('problem_description', $issue?->description) }}</textarea></x-field>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <x-field label="مستوى الأهمية *" name="severity">
                            <select name="severity" class="input">
                                @foreach (\App\Models\Task::PRIORITIES as $k => $l)<option value="{{ $k }}" @selected(old('severity', $issue?->severity ?? 'medium') === $k)>{{ $l }}</option>@endforeach
                            </select>
                        </x-field>
                        <x-field label="تأثير المشكلة على العمل" name="impact"><input name="impact" class="input" value="{{ old('impact', $issue?->impact) }}"></x-field>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <p class="text-sm font-medium">هل تحتاج إلى مساعدة؟</p>
                        <input type="hidden" name="needs_help" :value="needsHelp ? 1 : 0">
                        <div class="tabs"><button type="button" class="tab" :class="!needsHelp && 'tab-active'" @click="needsHelp=false">لا</button><button type="button" class="tab" :class="needsHelp && 'tab-active'" @click="needsHelp=true">نعم</button></div>
                    </div>
                    <x-field x-show="needsHelp" label="نوع المساعدة المطلوبة *" name="help_details"><textarea name="help_details" class="textarea min-h-16">{{ old('help_details', $issue?->help_details) }}</textarea></x-field>
                </div>
            </div>

            <x-field label="مرفقات داعمة" name="files" :hint="'صور، PDF، Word، Excel — حتى ' . \App\Tracker\Settings::get('max_upload_mb') . ' ميجابايت للملف'">
                <input type="file" name="files[]" multiple class="input h-auto py-1.5">
            </x-field>
        </div>
        <div class="card-footer justify-end mt-2"><button class="btn btn-default"><x-icon name="check" /> {{ $u ? 'تحديث الإرسال' : 'إرسال التحديث' }}</button></div>
    </form>

    <div class="card">
        <div class="card-header"><div class="card-title">التحديثات السابقة</div></div>
        <div class="card-content grid gap-1">
            @forelse ($history as $h)
                <a href="{{ route('updates.show', $h) }}" class="flex items-center gap-2 rounded-md px-2 py-2 hover:bg-accent">
                    <x-icon name="calendar" class="text-muted-foreground" />
                    <span class="tabular-nums text-sm">{{ $h->date->format('Y-m-d') }}</span>
                    @if ($h->has_problem)<span class="badge badge-destructive">مشكلة</span>@endif
                    @if ($h->comments_count)<span class="badge badge-info ms-auto">{{ $h->comments_count }} رد</span>@endif
                </a>
            @empty
                <x-empty title="لا توجد تحديثات" />
            @endforelse
            <div class="mt-2">{{ $history->links() }}</div>
        </div>
    </div>
</div>
@endsection
