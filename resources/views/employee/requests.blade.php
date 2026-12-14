{{--
    صفحة واحدة لثلاثة أنواع من الطلبات ($type): leave | sick | permission
    النموذج والجدول يتغيران حسب النوع. الإرسال: Employee\RequestController@store
--}}
@extends('layouts.app')
@php
    $titles = ['leave' => 'الإجازات السنوية', 'sick' => 'الإجازات المرضية', 'permission' => 'الاستئذانات'];
@endphp
@section('title', $titles[$type])
@section('content')
<x-page-header :title="$titles[$type]" :description="$type === 'leave' ? 'تُحسب أيام العمل الفعلية فقط وتُستثنى العطل الأسبوعية' : ($type === 'sick' ? 'أرفق التقرير الطبي مع الطلب' : 'استئذان خلال ساعات الدوام')" />

<div class="grid gap-6 lg:grid-cols-3">
    <div class="grid gap-6 content-start">
        @if ($type === 'leave')
            <div class="grid grid-cols-3 gap-3">
                <x-stat label="الرصيد" :value="$balance->total_days" />
                <x-stat label="المستخدم" :value="$balance->used_days" />
                <x-stat label="المتبقي" :value="$balance->remaining()" tone="success" />
            </div>
        @endif
        <form method="POST" action="{{ route('requests.store', $type) }}" enctype="multipart/form-data" class="card">@csrf
            <div class="card-header"><div class="card-title">طلب جديد</div></div>
            <div class="card-content grid gap-4">
                @if ($type === 'permission')
                    <x-field label="التاريخ" name="date"><input type="date" name="date" class="input" value="{{ old('date', today()->toDateString()) }}" required></x-field>
                    <div class="grid grid-cols-2 gap-3">
                        <x-field label="من" name="from_time"><input type="time" name="from_time" class="input" value="{{ old('from_time') }}" required></x-field>
                        <x-field label="إلى" name="to_time"><input type="time" name="to_time" class="input" value="{{ old('to_time') }}" required></x-field>
                    </div>
                    <x-field label="سبب الاستئذان" name="reason"><textarea name="reason" class="textarea" required>{{ old('reason') }}</textarea></x-field>
                @else
                    <div class="grid grid-cols-2 gap-3">
                        <x-field label="من تاريخ" name="start_date"><input type="date" name="start_date" class="input" value="{{ old('start_date') }}" required></x-field>
                        <x-field label="إلى تاريخ" name="end_date"><input type="date" name="end_date" class="input" value="{{ old('end_date') }}" required></x-field>
                    </div>
                    <x-field :label="$type === 'sick' ? 'سبب الإجازة' : 'ملاحظات (اختياري)'" name="reason"><textarea name="reason" class="textarea" @if($type==='sick') required @endif>{{ old('reason') }}</textarea></x-field>
                    @if ($type === 'sick')
                        <x-field label="التقرير / العذر الطبي" name="file"><input type="file" name="file" class="input h-auto py-1.5" required></x-field>
                    @endif
                @endif
                <button class="btn btn-default">إرسال الطلب</button>
            </div>
        </form>
    </div>

    <div class="card lg:col-span-2 content-start">
        <div class="card-header"><div class="card-title">طلباتي السابقة</div></div>
        <div class="card-content table-wrap">
            @if ($items->count())
            <table class="table">
                <thead><tr>
                    @if ($type === 'permission')<th>التاريخ</th><th>الوقت</th><th>المدة</th>@else<th>من</th><th>إلى</th><th>الأيام</th>@endif
                    <th>السبب</th><th>الحالة</th><th>ملاحظة الإدارة</th><th></th>
                </tr></thead>
                <tbody>
                @foreach ($items as $i)
                    <tr>
                        @if ($type === 'permission')
                            <td class="tabular-nums">{{ $i->date->format('Y-m-d') }}</td><td class="tabular-nums">{{ substr($i->from_time, 0, 5) }} - {{ substr($i->to_time, 0, 5) }}</td><td>{{ $i->minutes }} د</td>
                        @else
                            <td class="tabular-nums">{{ $i->start_date->format('Y-m-d') }}</td><td class="tabular-nums">{{ $i->end_date->format('Y-m-d') }}</td><td>{{ $i->working_days ?? $i->days }}</td>
                        @endif
                        <td class="max-w-48 truncate text-muted-foreground">{{ $i->reason ?? '—' }}</td>
                        <td><x-status :value="$i->status" kind="request" /></td>
                        <td class="text-muted-foreground max-w-48 truncate">{{ $i->admin_note ?? '—' }}</td>
                        <td>
                            @if ($type === 'leave' && $i->status === 'pending')
                                <form method="POST" action="{{ route('requests.cancel', $i) }}">@csrf<button class="btn btn-ghost btn-sm text-destructive">إلغاء</button></form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            @else
                <x-empty title="لا توجد طلبات سابقة" icon="calendar" />
            @endif
        </div>
    </div>
</div>
@endsection
