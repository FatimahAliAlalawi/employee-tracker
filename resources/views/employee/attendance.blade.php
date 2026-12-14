{{--
    الحضور والانصراف (الموظف).
    زر الحضور/الانصراف يستخدم مكوّن Alpine "attendance" المعرّف في resources/js/app.js:
    يطلب الموقع من المتصفح (يتطلب HTTPS في الإنتاج) ثم يرسل POST إلى attendance.check-in / check-out.
--}}
@extends('layouts.app')
@section('title', 'الحضور والانصراف')
@section('content')
<x-page-header title="الحضور والانصراف" description="سجل حضورك وانصرافك، وراجع سجلك لآخر 30 يوماً" />

@php
    $open = $today->first(fn ($r) => $r->check_in_at && ! $r->check_out_at);
    $u = auth()->user();
@endphp
<div class="grid gap-6 lg:grid-cols-3 mb-6">
    <div class="card lg:col-span-1" x-data="attendance('{{ route('attendance.check-in') }}', '{{ route('attendance.check-out') }}')">
        <div class="card-header">
            <div class="card-title">تسجيل اليوم</div>
            <div class="card-description">الفترة: {{ \App\Models\User::SHIFTS[$u->shift] }} @if($geo) · <span class="inline-flex items-center gap-1"><x-icon name="map-pin" class="size-3" /> يتطلب الموقع</span>@endif</div>
        </div>
        <div class="card-content grid gap-4">
            <div class="text-center py-4">
                <div class="text-4xl font-semibold tabular-nums" x-data="{ t: '' }" x-init="setInterval(() => t = new Date().toLocaleTimeString('ar-SA', {hour: '2-digit', minute: '2-digit', second: '2-digit'}), 1000)" x-text="t"></div>
                <div class="muted mt-1">{{ now()->translatedFormat('l j F') }}</div>
            </div>
            @if ($open)
                <button class="btn btn-destructive btn-lg w-full" :disabled="loading" @click="submit('out')"><x-icon name="logout" /> تسجيل الانصراف</button>
            @else
                <button class="btn btn-default btn-lg w-full" :disabled="loading" @click="submit('in')"><x-icon name="log-in" /> تسجيل الحضور</button>
            @endif
            <p x-show="message" x-cloak x-text="message" class="text-sm text-center" :class="error ? 'text-destructive' : 'text-success'"></p>
            @foreach ($today as $r)
                <div class="flex items-center justify-between rounded-md border p-3 text-sm">
                    <span>{{ $r->period === 'morning' ? 'الصباحية' : 'المسائية' }}</span>
                    <span class="tabular-nums">{{ $r->check_in_at?->format('H:i') }} → {{ $r->check_out_at?->format('H:i') ?? '…' }}</span>
                    <x-status :value="$r->status" kind="attendance" />
                </div>
            @endforeach
        </div>
    </div>

    <div class="card lg:col-span-2">
        <div class="card-header"><div class="card-title">مواعيد الدوام</div></div>
        <div class="card-content grid sm:grid-cols-2 gap-4 text-sm">
            @foreach (['morning' => 'الفترة الصباحية', 'evening' => 'الفترة المسائية'] as $p => $label)
                <div class="rounded-lg border p-4 {{ in_array($u->shift, [$p, 'both']) ? 'border-primary/40 bg-muted/50' : 'opacity-60' }}">
                    <p class="font-medium mb-1">{{ $label }}</p>
                    <p class="tabular-nums text-muted-foreground">{{ \App\Tracker\Settings::get($p.'_start') }} — {{ \App\Tracker\Settings::get($p.'_end') }}</p>
                </div>
            @endforeach
            <div class="rounded-lg border p-4"><p class="font-medium mb-1">فترة السماح</p><p class="text-muted-foreground">{{ \App\Tracker\Settings::get('grace_minutes') }} دقيقة</p></div>
            <div class="rounded-lg border p-4"><p class="font-medium mb-1">أيام العمل</p><p class="text-muted-foreground">{{ collect(\App\Tracker\Settings::get('work_days'))->map(fn ($d) => \App\Tracker\WorkCalendar::DAY_NAMES[$d])->join('، ') }}</p></div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><div class="card-title">سجل آخر 30 يوماً</div></div>
    <div class="card-content table-wrap">
        @if ($records->count())
        <table class="table">
            <thead><tr><th>التاريخ</th><th>الفترة</th><th>الحضور</th><th>الانصراف</th><th>ساعات العمل</th><th>التأخير</th><th>الحالة</th></tr></thead>
            <tbody>
            @foreach ($records as $r)
                <tr>
                    <td class="tabular-nums">{{ $r->date->format('Y-m-d') }} <span class="text-muted-foreground text-xs">{{ $r->date->translatedFormat('l') }}</span></td>
                    <td>{{ $r->period === 'morning' ? 'صباحية' : 'مسائية' }}</td>
                    <td class="tabular-nums">{{ $r->check_in_at?->format('H:i') ?? '—' }}</td>
                    <td class="tabular-nums">{{ $r->check_out_at?->format('H:i') ?? '—' }}</td>
                    <td class="tabular-nums">{{ $r->worked_minutes ? intdiv($r->worked_minutes, 60) . 'س ' . ($r->worked_minutes % 60) . 'د' : '—' }}</td>
                    <td class="tabular-nums">{{ $r->late_minutes ? $r->late_minutes . ' د' : '—' }}</td>
                    <td><x-status :value="$r->status" kind="attendance" /></td>
                </tr>
            @endforeach
            </tbody>
        </table>
        @else
            <x-empty title="لا توجد سجلات" icon="clock" />
        @endif
    </div>
</div>
@endsection
