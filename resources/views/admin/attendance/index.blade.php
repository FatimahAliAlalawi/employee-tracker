{{-- سجلات الحضور (الإدارة). التعديل اليدوي عبر نافذة لكل سجل ⇒ Admin\AttendanceController@update --}}
@extends('layouts.app')
@section('title', 'الحضور والانصراف')
@section('content')
<x-page-header title="الحضور والانصراف" description="متابعة الحضور والتأخير وتعديل السجلات">
    <a href="{{ route('admin.attendance.audits') }}" class="btn btn-outline"><x-icon name="shield" /> سجل تدقيق الحضور</a>
    <a href="{{ route('admin.settings') }}#attendance" class="btn btn-outline"><x-icon name="settings" /> إعدادات الدوام</a>
</x-page-header>

<form class="card py-4 mb-4"><div class="px-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-6 items-end">
    <x-field label="من"><input type="date" name="from" value="{{ $from->toDateString() }}" class="input"></x-field>
    <x-field label="إلى"><input type="date" name="to" value="{{ $to->toDateString() }}" class="input"></x-field>
    <x-field label="الموظف"><select name="user_id" class="input"><option value="">الكل</option>@foreach ($users as $u)<option value="{{ $u->id }}" @selected(request('user_id') == $u->id)>{{ $u->name }}</option>@endforeach</select></x-field>
    <x-field label="القسم"><select name="department_id" class="input"><option value="">الكل</option>@foreach ($departments as $d)<option value="{{ $d->id }}" @selected(request('department_id') == $d->id)>{{ $d->name }}</option>@endforeach</select></x-field>
    <x-field label="الحالة"><select name="status" class="input"><option value="">الكل</option>@foreach (['present' => 'منتظم', 'late' => 'متأخر', 'early_leave' => 'انصراف مبكر', 'absent' => 'غائب'] as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach</select></x-field>
    <button class="btn btn-default"><x-icon name="search" /> عرض</button>
</div></form>

<div class="flex flex-wrap gap-2 mb-4">
    @foreach (['present' => 'منتظم', 'late' => 'متأخر', 'early_leave' => 'انصراف مبكر', 'absent' => 'غائب'] as $k => $l)
        <span class="badge badge-outline text-sm px-3 py-1">{{ $l }}: {{ $summary[$k] ?? 0 }}</span>
    @endforeach
</div>

<div class="card py-0">
    @if ($records->count())
    <div class="table-wrap"><table class="table">
        <thead><tr><th>الموظف</th><th>التاريخ</th><th>الفترة</th><th>الحضور</th><th>الانصراف</th><th>العمل</th><th>التأخير</th><th>المسافة</th><th>IP</th><th>الحالة</th><th></th></tr></thead>
        <tbody>
        @foreach ($records as $r)
            <tr>
                <td><div class="flex items-center gap-2"><x-avatar :user="$r->user" size="size-7" /><div><p class="font-medium">{{ $r->user->name }}</p><p class="text-xs text-muted-foreground">{{ $r->user->department?->name }}</p></div></div></td>
                <td class="tabular-nums">{{ $r->date->format('Y-m-d') }}</td>
                <td>{{ $r->period === 'morning' ? 'صباحية' : 'مسائية' }}</td>
                <td class="tabular-nums">{{ $r->check_in_at?->format('H:i') ?? '—' }}</td>
                <td class="tabular-nums">{{ $r->check_out_at?->format('H:i') ?? '—' }}</td>
                <td class="tabular-nums">{{ $r->worked_minutes ? intdiv($r->worked_minutes, 60) . ':' . str_pad($r->worked_minutes % 60, 2, '0', STR_PAD_LEFT) : '—' }}</td>
                <td class="tabular-nums">{{ $r->late_minutes ?: '—' }}</td>
                <td class="tabular-nums text-muted-foreground">{{ $r->check_in_distance !== null ? $r->check_in_distance . ' م' : '—' }}</td>
                <td class="text-xs text-muted-foreground" dir="ltr">{{ $r->check_in_ip }}</td>
                <td><x-status :value="$r->status" kind="attendance" /></td>
                <td>
                    <x-dialog title="تعديل سجل الحضور" :description="$r->user->name . ' · ' . $r->date->format('Y-m-d')">
                        <x-slot:trigger><button type="button" class="btn btn-ghost btn-icon size-8"><x-icon name="pencil" /></button></x-slot:trigger>
                        <form method="POST" action="{{ route('admin.attendance.update', $r) }}" class="grid gap-4">@csrf @method('PUT')
                            <div class="grid grid-cols-2 gap-3">
                                <x-field label="الحضور"><input type="time" name="check_in" class="input" value="{{ $r->check_in_at?->format('H:i') }}"></x-field>
                                <x-field label="الانصراف"><input type="time" name="check_out" class="input" value="{{ $r->check_out_at?->format('H:i') }}"></x-field>
                            </div>
                            <x-field label="الحالة"><select name="status" class="input">@foreach (['present' => 'منتظم', 'late' => 'متأخر', 'early_leave' => 'انصراف مبكر', 'absent' => 'غائب'] as $k => $l)<option value="{{ $k }}" @selected($r->status === $k)>{{ $l }}</option>@endforeach</select></x-field>
                            <x-field label="سبب التعديل (إلزامي)"><textarea name="note" class="textarea min-h-16" required></textarea></x-field>
                            <button class="btn btn-default">حفظ التعديل</button>
                        </form>
                    </x-dialog>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    <div class="p-4">{{ $records->links() }}</div>
    @else
        <x-empty title="لا توجد سجلات في هذه الفترة" icon="clock" />
    @endif
</div>
@endsection
