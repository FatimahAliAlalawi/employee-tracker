{{-- نموذج إضافة/تعديل موظف. $employee->exists يحدد الوضع --}}
@extends('layouts.app')
@section('title', $employee->exists ? 'تعديل موظف' : 'موظف جديد')
@section('content')
<x-page-header :title="$employee->exists ? 'تعديل: ' . $employee->name : 'إضافة موظف جديد'">
    <a href="{{ route('admin.employees.index') }}" class="btn btn-outline"><x-icon name="chevron-left" /> رجوع</a>
</x-page-header>
<form method="POST" action="{{ $employee->exists ? route('admin.employees.update', $employee) : route('admin.employees.store') }}" class="card max-w-3xl" x-data="{ gen: {{ $employee->exists ? 'false' : 'true' }} }">
    @csrf @if ($employee->exists) @method('PUT') @endif
    <div class="card-content grid gap-5 sm:grid-cols-2">
        <x-field label="الاسم الكامل" name="name"><input name="name" class="input" value="{{ old('name', $employee->name) }}" required></x-field>
        <x-field label="البريد الإلكتروني" name="email"><input type="email" name="email" class="input" dir="ltr" value="{{ old('email', $employee->email) }}" required></x-field>
        <x-field label="القسم" name="department_id"><select name="department_id" class="input"><option value="">— بدون —</option>@foreach ($departments as $d)<option value="{{ $d->id }}" @selected(old('department_id', $employee->department_id) == $d->id)>{{ $d->name }}</option>@endforeach</select></x-field>
        <x-field label="المسمى الوظيفي" name="job_title"><input name="job_title" class="input" value="{{ old('job_title', $employee->job_title) }}"></x-field>
        <x-field label="الجوال" name="phone"><input name="phone" class="input" dir="ltr" value="{{ old('phone', $employee->phone) }}"></x-field>
        <x-field label="فترة العمل" name="shift"><select name="shift" class="input">@foreach (\App\Models\User::SHIFTS as $k => $l)<option value="{{ $k }}" @selected(old('shift', $employee->shift) === $k)>{{ $l }}</option>@endforeach</select></x-field>
        @if (auth()->user()->isSuperAdmin())
            <x-field label="الدور / الصلاحية" name="role"><select name="role" class="input">@foreach (\App\Models\User::ROLES as $k => $l)<option value="{{ $k }}" @selected(old('role', $employee->role) === $k)>{{ $l }}</option>@endforeach</select></x-field>
        @endif
        <x-field label="الحالة"><label class="label font-normal h-9"><input type="checkbox" name="is_active" value="1" class="checkbox" @checked(old('is_active', $employee->is_active))> الحساب نشط</label></x-field>

        <div class="sm:col-span-2 rounded-lg border p-4 grid gap-4">
            <p class="font-medium text-sm">بيانات الدخول</p>
            @unless ($employee->exists)
                <label class="label font-normal"><input type="checkbox" name="generate_password" value="1" class="checkbox" x-model="gen"> توليد كلمة مرور عشوائية</label>
            @endunless
            <x-field x-show="!gen" :label="$employee->exists ? 'كلمة مرور جديدة (اتركها فارغة لعدم التغيير)' : 'كلمة المرور'" name="password"><input type="text" name="password" class="input" dir="ltr" autocomplete="new-password"></x-field>
            @unless ($employee->exists)
                <label class="label font-normal"><input type="checkbox" name="send_credentials" value="1" class="checkbox" checked> إرسال بيانات الدخول إلى بريد الموظف</label>
            @endunless
        </div>
    </div>
    <div class="card-footer justify-end gap-2"><button class="btn btn-default"><x-icon name="check" /> حفظ</button></div>
</form>
@endsection
