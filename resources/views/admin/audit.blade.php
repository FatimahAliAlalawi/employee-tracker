{{-- سجل التدقيق العام --}}
@extends('layouts.app')
@section('title', 'سجل التدقيق')
@section('content')
<x-page-header title="سجل التدقيق" description="توثيق العمليات والتغييرات داخل النظام">
    <a href="{{ route('admin.attendance.audits') }}" class="btn btn-outline"><x-icon name="clock" /> تدقيق الحضور</a>
</x-page-header>
<form class="flex flex-wrap gap-2 mb-4">
    <select name="user_id" class="input w-48"><option value="">كل المستخدمين</option>@foreach ($users as $u)<option value="{{ $u->id }}" @selected(request('user_id') == $u->id)>{{ $u->name }}</option>@endforeach</select>
    <select name="action" class="input w-40"><option value="">كل العمليات</option>@foreach ($actions as $a)<option value="{{ $a }}" @selected(request('action') === $a)>{{ $a }}</option>@endforeach</select>
    <input type="date" name="date" value="{{ request('date') }}" class="input w-44">
    <button class="btn btn-outline">تصفية</button>
</form>
<div class="card py-0">
    <div class="table-wrap"><table class="table">
        <thead><tr><th>الوقت</th><th>المستخدم</th><th>العملية</th><th>الوصف</th><th>العنصر</th><th>IP</th></tr></thead>
        <tbody>
        @forelse ($logs as $l)
            <tr>
                <td class="tabular-nums whitespace-nowrap">{{ $l->created_at->format('Y-m-d H:i') }}</td>
                <td>{{ $l->user?->name ?? 'النظام' }}</td>
                <td><code class="kbd" dir="ltr">{{ $l->action }}</code></td>
                <td class="max-w-96">{{ $l->description }}</td>
                <td class="text-xs text-muted-foreground" dir="ltr">{{ $l->subject_type ? $l->subject_type . '#' . $l->subject_id : '' }}</td>
                <td class="text-xs text-muted-foreground" dir="ltr">{{ $l->ip }}</td>
            </tr>
        @empty
            <tr><td colspan="6"><x-empty title="لا توجد عمليات" icon="shield" /></td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="p-4">{{ $logs->links() }}</div>
</div>
@endsection
