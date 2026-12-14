{{-- قائمة المشكلات (مرتبة حسب الخطورة) --}}
@extends('layouts.app')
@section('title', 'المشكلات')
@section('content')
<x-page-header title="إدارة المشكلات" description="المشكلات والعوائق التي أبلغ عنها الموظفون">
    <div class="tabs">
        @foreach (['open_all' => 'غير المحلولة', 'open' => 'مفتوحة', 'in_progress' => 'قيد المعالجة', 'resolved' => 'محلولة', 'all' => 'الكل'] as $k => $l)
            <a href="{{ route('admin.issues.index', ['status' => $k]) }}" class="tab {{ $status === $k ? 'tab-active' : '' }}">{{ $l }}</a>
        @endforeach
    </div>
</x-page-header>
<div class="card py-0">
    @if ($issues->count())
    <div class="table-wrap"><table class="table">
        <thead><tr><th>المشكلة</th><th>الموظف</th><th>الخطورة</th><th>يحتاج مساعدة</th><th>الحالة</th><th>التاريخ</th></tr></thead>
        <tbody>
        @foreach ($issues as $i)
            <tr class="cursor-pointer" onclick="location='{{ route('admin.issues.show', $i) }}'">
                <td class="max-w-96"><p class="truncate font-medium">{{ $i->description }}</p>@if($i->impact)<p class="text-xs text-muted-foreground truncate">التأثير: {{ $i->impact }}</p>@endif</td>
                <td>{{ $i->user->name }}</td>
                <td><x-status :value="$i->severity" kind="priority" /></td>
                <td>@if($i->needs_help)<span class="badge badge-warning">نعم</span>@else<span class="text-muted-foreground">—</span>@endif</td>
                <td><x-status :value="$i->status" kind="issue" /></td>
                <td class="text-xs text-muted-foreground">{{ $i->created_at->diffForHumans() }}</td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    <div class="p-4">{{ $issues->links() }}</div>
    @else
        <x-empty title="لا توجد مشكلات" icon="check" />
    @endif
</div>
@endsection
