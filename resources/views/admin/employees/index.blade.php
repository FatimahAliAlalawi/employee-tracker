{{-- قائمة الموظفين (أو مديري النظام عند $adminsPage). البحث والتصفية عبر GET --}}
@extends('layouts.app')
@section('title', $adminsPage ? 'مديرو النظام' : 'الموظفون')
@section('content')
<x-page-header :title="$adminsPage ? 'مديرو النظام' : 'الموظفون'" :description="$adminsPage ? 'حسابات الإدارة وصلاحياتها' : 'إضافة الموظفين وإدارة حساباتهم'">
    <a href="{{ route('admin.employees.create', $adminsPage ? ['role' => 'admin'] : []) }}" class="btn btn-default"><x-icon name="plus" /> {{ $adminsPage ? 'مدير جديد' : 'موظف جديد' }}</a>
</x-page-header>

@unless ($adminsPage)
<form class="flex flex-wrap gap-2 mb-4">
    <div class="relative"><x-icon name="search" class="absolute top-2.5 start-2.5 text-muted-foreground" /><input name="q" value="{{ request('q') }}" placeholder="بحث بالاسم أو البريد..." class="input w-64 ps-8"></div>
    <select name="department_id" class="input w-48" onchange="this.form.submit()"><option value="">كل الأقسام</option>@foreach ($departments as $d)<option value="{{ $d->id }}" @selected(request('department_id') == $d->id)>{{ $d->name }}</option>@endforeach</select>
    <select name="status" class="input w-36" onchange="this.form.submit()"><option value="">كل الحالات</option><option value="active" @selected(request('status') === 'active')>نشط</option><option value="inactive" @selected(request('status') === 'inactive')>معطل</option></select>
    <button class="btn btn-outline">بحث</button>
</form>
@endunless

<div class="card py-0">
    @if ($employees->count())
    <div class="table-wrap"><table class="table">
        <thead><tr><th>الموظف</th><th>القسم</th><th>المسمى</th><th>الفترة</th>@if($adminsPage)<th>الدور</th>@endif<th>آخر دخول</th><th>الحالة</th><th></th></tr></thead>
        <tbody>
        @foreach ($employees as $e)
            <tr>
                <td><div class="flex items-center gap-2"><x-avatar :user="$e" /><div><p class="font-medium">{{ $e->name }}</p><p class="text-xs text-muted-foreground" dir="ltr">{{ $e->email }}</p></div></div></td>
                <td>{{ $e->department?->name ?? '—' }}</td>
                <td class="text-muted-foreground">{{ $e->job_title ?? '—' }}</td>
                <td>{{ \App\Models\User::SHIFTS[$e->shift] }}</td>
                @if($adminsPage)<td><span class="badge badge-secondary">{{ \App\Models\User::ROLES[$e->role] }}</span></td>@endif
                <td class="text-xs text-muted-foreground tabular-nums">{{ $e->last_login_at?->diffForHumans() ?? 'لم يدخل' }}</td>
                <td>@if($e->is_active)<span class="badge badge-success">نشط</span>@else<span class="badge badge-destructive">معطل</span>@endif @if($e->locked_until?->isFuture())<span class="badge badge-warning">مقفل</span>@endif</td>
                <td>
                    <div x-data="{ open: false }" class="relative" @click.outside="open = false">
                        <button class="btn btn-ghost btn-icon size-8" @click="open = !open">⋯</button>
                        <div x-show="open" x-cloak class="absolute end-0 z-10 mt-1 w-52 rounded-md border bg-popover p-1 shadow-md">
                            <a href="{{ route('admin.employees.edit', $e) }}" class="flex items-center gap-2 rounded-sm px-2 py-1.5 text-sm hover:bg-accent"><x-icon name="pencil" /> تعديل</a>
                            <a href="{{ route('admin.performance.index', ['user' => $e->id]) }}" class="flex items-center gap-2 rounded-sm px-2 py-1.5 text-sm hover:bg-accent"><x-icon name="trending" /> الأداء</a>
                            <form method="POST" action="{{ route('admin.employees.reset-password', $e) }}" onsubmit="return confirm('توليد كلمة مرور جديدة؟')">@csrf<input type="hidden" name="send" value="1"><button class="flex w-full items-center gap-2 rounded-sm px-2 py-1.5 text-sm hover:bg-accent"><x-icon name="key" /> إعادة تعيين كلمة المرور</button></form>
                            <form method="POST" action="{{ route('admin.employees.toggle', $e) }}">@csrf<button class="flex w-full items-center gap-2 rounded-sm px-2 py-1.5 text-sm hover:bg-accent {{ $e->is_active ? 'text-destructive' : '' }}"><x-icon name="{{ $e->is_active ? 'x' : 'check' }}" /> {{ $e->is_active ? 'تعطيل الحساب' : 'تفعيل الحساب' }}</button></form>
                        </div>
                    </div>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    <div class="p-4">{{ $employees->links() }}</div>
    @else
        <x-empty title="لا يوجد موظفون" icon="users" />
    @endif
</div>
@endsection
