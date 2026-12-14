{{-- سجل تدقيق الحضور: كل محاولة تسجيل (ناجحة/مرفوضة) وكل تعديل يدوي --}}
@extends('layouts.app')
@section('title', 'سجل تدقيق الحضور')
@section('content')
<x-page-header title="سجل تدقيق الحضور" description="المحاولات المرفوضة تظهر بسببها — مفيدة لتشخيص مشاكل الموقع و IP">
    <div class="tabs">
        @foreach (['' => 'الكل', 'check_in' => 'حضور', 'check_out' => 'انصراف', 'rejected' => 'مرفوض', 'manual_edit' => 'تعديل يدوي'] as $k => $l)
            <a href="{{ route('admin.attendance.audits', $k ? ['action' => $k] : []) }}" class="tab {{ request('action', '') === $k ? 'tab-active' : '' }}">{{ $l }}</a>
        @endforeach
    </div>
</x-page-header>
<div class="card py-0">
    <div class="table-wrap"><table class="table">
        <thead><tr><th>الوقت</th><th>المستخدم</th><th>العملية</th><th>الموظف المعني</th><th>التفاصيل</th><th>IP</th></tr></thead>
        <tbody>
        @forelse ($audits as $a)
            @php $labels = ['check_in' => ['حضور', 'success'], 'check_out' => ['انصراف', 'info'], 'rejected' => ['مرفوض', 'destructive'], 'manual_edit' => ['تعديل يدوي', 'warning']]; [$l, $v] = $labels[$a->action] ?? [$a->action, 'outline']; @endphp
            <tr>
                <td class="tabular-nums whitespace-nowrap">{{ $a->created_at->format('Y-m-d H:i:s') }}</td>
                <td>{{ $a->user?->name }}</td>
                <td><span class="badge badge-{{ $v }}">{{ $l }}</span></td>
                <td>{{ $a->record?->user?->name ?? '—' }}</td>
                <td class="text-xs text-muted-foreground max-w-96">
                    @if ($a->note)<p>{{ $a->note }}</p>@endif
                    @if ($a->old_values)<p dir="ltr" class="text-start">قبل: {{ json_encode($a->old_values, JSON_UNESCAPED_UNICODE) }}</p>@endif
                    @if ($a->new_values)<p dir="ltr" class="text-start">بعد: {{ json_encode($a->new_values, JSON_UNESCAPED_UNICODE) }}</p>@endif
                </td>
                <td class="text-xs" dir="ltr">{{ $a->ip }}</td>
            </tr>
        @empty
            <tr><td colspan="6"><x-empty title="لا توجد سجلات" /></td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="p-4">{{ $audits->links() }}</div>
</div>
@endsection
