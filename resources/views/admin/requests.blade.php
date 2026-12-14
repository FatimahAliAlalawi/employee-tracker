{{--
    إدارة الطلبات ($type = leave | sick | permission) — صفحة واحدة.
    القرار عبر نافذة ⇒ Admin\RequestController@decide. في الإجازات السنوية يظهر جدول الأرصدة وتعديلها.
--}}
@extends('layouts.app')
@php $titles = ['leave' => 'الإجازات السنوية', 'sick' => 'الإجازات المرضية', 'permission' => 'الاستئذانات']; @endphp
@section('title', $titles[$type])
@section('content')
<x-page-header :title="'إدارة ' . $titles[$type]" description="مراجعة الطلبات واتخاذ القرار">
    <div class="tabs">
        @foreach (['pending' => 'قيد المراجعة', 'approved' => 'مقبولة', 'rejected' => 'مرفوضة', 'all' => 'الكل'] as $k => $l)
            <a href="{{ route('admin.requests.index', [$type, 'status' => $k]) }}" class="tab {{ $status === $k ? 'tab-active' : '' }}">{{ $l }} @if($k !== 'all')<span class="text-xs text-muted-foreground">({{ $counts[$k] ?? 0 }})</span>@endif</a>
        @endforeach
    </div>
</x-page-header>

<div class="card py-0 mb-6">
    @if ($items->count())
    <div class="table-wrap"><table class="table">
        <thead><tr><th>الموظف</th>
            @if ($type === 'permission')<th>التاريخ</th><th>الوقت</th><th>المدة</th>@else<th>من</th><th>إلى</th><th>الأيام</th>@endif
            <th>السبب</th>@if($type === 'sick')<th>المرفق</th>@endif<th>الحالة</th><th>القرار</th></tr></thead>
        <tbody>
        @foreach ($items as $i)
            <tr>
                <td><p class="font-medium">{{ $i->user->name }}</p><p class="text-xs text-muted-foreground">{{ $i->user->department?->name }} · {{ $i->created_at->diffForHumans() }}</p></td>
                @if ($type === 'permission')
                    <td class="tabular-nums">{{ $i->date->format('Y-m-d') }}</td><td class="tabular-nums">{{ substr($i->from_time, 0, 5) }}–{{ substr($i->to_time, 0, 5) }}</td><td>{{ $i->minutes }} د</td>
                @else
                    <td class="tabular-nums">{{ $i->start_date->format('Y-m-d') }}</td><td class="tabular-nums">{{ $i->end_date->format('Y-m-d') }}</td><td class="tabular-nums">{{ $i->working_days ?? $i->days }}</td>
                @endif
                <td class="max-w-64 text-muted-foreground">{{ $i->reason ?? '—' }}</td>
                @if ($type === 'sick')<td class="min-w-48"><x-attachments :items="$i->attachments" /></td>@endif
                <td><x-status :value="$i->status" kind="request" />@if($i->reviewer)<p class="text-xs text-muted-foreground mt-1">{{ $i->reviewer->name }}</p>@endif</td>
                <td>
                    @if ($i->status === 'pending')
                        <x-dialog title="اتخاذ قرار" :description="$i->user->name">
                            <x-slot:trigger><button type="button" class="btn btn-outline btn-sm">مراجعة</button></x-slot:trigger>
                            <form method="POST" action="{{ route('admin.requests.decide', [$type, $i->id]) }}" class="grid gap-4">@csrf
                                @if ($type === 'leave')
                                    @php $b = $i->user->leaveBalance($i->start_date->year); @endphp
                                    <div class="rounded-md bg-muted p-3 text-sm">الرصيد المتبقي: <b>{{ $b->remaining() }}</b> يوم — المطلوب: <b>{{ $i->working_days }}</b> يوم</div>
                                @endif
                                <x-field label="ملاحظة للموظف (اختياري)"><textarea name="admin_note" class="textarea min-h-16"></textarea></x-field>
                                <div class="flex gap-2"><button name="decision" value="approved" class="btn btn-default flex-1"><x-icon name="check" /> موافقة</button><button name="decision" value="rejected" class="btn btn-destructive flex-1"><x-icon name="x" /> رفض</button></div>
                            </form>
                        </x-dialog>
                    @else
                        <span class="text-xs text-muted-foreground">{{ $i->admin_note }}</span>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    <div class="p-4">{{ $items->links() }}</div>
    @else
        <x-empty title="لا توجد طلبات" icon="inbox" />
    @endif
</div>

@if ($type === 'leave')
<div class="card py-0">
    <div class="card-header pt-6"><div class="card-title">أرصدة الإجازات {{ now()->year }}</div><div class="card-description">متابعة الاستهلاك وتعديل الرصيد</div></div>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>الموظف</th><th>الرصيد</th><th>المستخدم</th><th>المتبقي</th><th class="w-48">الاستهلاك</th><th></th></tr></thead>
        <tbody>
        @foreach ($balances as $b)
            <tr>
                <td class="font-medium">{{ $b['user']->name }}</td>
                <td class="tabular-nums">{{ $b['balance']->total_days }}</td>
                <td class="tabular-nums">{{ $b['balance']->used_days }}</td>
                <td class="tabular-nums font-medium">{{ $b['balance']->remaining() }}</td>
                <td><x-progress :value="$b['balance']->total_days > 0 ? $b['balance']->used_days / $b['balance']->total_days * 100 : 0" /></td>
                <td>
                    <x-dialog :title="'تعديل رصيد ' . $b['user']->name">
                        <x-slot:trigger><button type="button" class="btn btn-ghost btn-icon size-8"><x-icon name="pencil" /></button></x-slot:trigger>
                        <form method="POST" action="{{ route('admin.requests.balance', $b['user']) }}" class="grid gap-4">@csrf
                            <x-field label="السنة"><input type="number" name="year" value="{{ now()->year }}" class="input"></x-field>
                            <x-field label="إجمالي الرصيد (يوم)"><input type="number" step="0.5" name="total_days" value="{{ $b['balance']->total_days }}" class="input"></x-field>
                            <button class="btn btn-default">حفظ</button>
                        </form>
                    </x-dialog>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
</div>
@endif
@endsection
