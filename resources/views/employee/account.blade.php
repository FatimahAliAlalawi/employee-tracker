{{-- إعدادات الحساب: تغيير كلمة المرور + بيانات الدخول + تسجيل الخروج --}}
@extends('layouts.app')
@section('title', 'إعدادات الحساب')
@section('content')
<x-page-header title="إعدادات الحساب" />
@php $u = auth()->user(); @endphp
<div class="grid gap-6 lg:grid-cols-2 max-w-4xl">
    <div class="card">
        <div class="card-header"><div class="card-title">بيانات الحساب</div></div>
        <div class="card-content grid gap-3 text-sm">
            <div class="flex justify-between"><span class="muted">الاسم</span><span>{{ $u->name }}</span></div>
            <div class="flex justify-between"><span class="muted">البريد</span><span dir="ltr">{{ $u->email }}</span></div>
            <div class="flex justify-between"><span class="muted">القسم</span><span>{{ $u->department?->name ?? '—' }}</span></div>
            <div class="flex justify-between"><span class="muted">المسمى</span><span>{{ $u->job_title ?? '—' }}</span></div>
            <div class="flex justify-between"><span class="muted">الفترة</span><span>{{ \App\Models\User::SHIFTS[$u->shift] }}</span></div>
            <div class="flex justify-between"><span class="muted">آخر دخول</span><span class="tabular-nums">{{ $u->last_login_at?->format('Y-m-d H:i') }}</span></div>
            <form method="POST" action="{{ route('logout') }}" class="border-t pt-4">@csrf<button class="btn btn-outline w-full"><x-icon name="logout" /> تسجيل الخروج</button></form>
        </div>
    </div>
    <form method="POST" action="{{ route('account.password') }}" class="card">@csrf
        <div class="card-header"><div class="card-title">تغيير كلمة المرور</div><div class="card-description">8 أحرف على الأقل وتحتوي حروفاً وأرقاماً</div></div>
        <div class="card-content grid gap-4">
            <x-field label="كلمة المرور الحالية" name="current_password"><input type="password" name="current_password" class="input" required></x-field>
            <x-field label="كلمة المرور الجديدة" name="password"><input type="password" name="password" class="input" required></x-field>
            <x-field label="تأكيد كلمة المرور" name="password_confirmation"><input type="password" name="password_confirmation" class="input" required></x-field>
            <button class="btn btn-default"><x-icon name="key" /> حفظ</button>
        </div>
    </form>
</div>
@endsection
