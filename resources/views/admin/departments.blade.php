{{-- الأقسام: بطاقات + إنشاء/تعديل/حذف عبر نوافذ --}}
@extends('layouts.app')
@section('title', 'الأقسام')
@section('content')
<x-page-header title="الأقسام" description="الهيكل الإداري للمنشأة">
    <x-dialog title="قسم جديد">
        <x-slot:trigger><button type="button" class="btn btn-default"><x-icon name="plus" /> قسم جديد</button></x-slot:trigger>
        <form method="POST" action="{{ route('admin.departments.store') }}" class="grid gap-4">@csrf
            <x-field label="اسم القسم"><input name="name" class="input" required></x-field>
            <x-field label="الوصف"><textarea name="description" class="textarea"></textarea></x-field>
            <button class="btn btn-default">إنشاء</button>
        </form>
    </x-dialog>
</x-page-header>
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
    @forelse ($departments as $d)
        <div class="card">
            <div class="card-header"><div class="card-title flex items-center gap-2"><x-icon name="building" /> {{ $d->name }}</div><div class="card-description">{{ $d->description ?: 'بدون وصف' }}</div></div>
            <div class="card-content flex items-center justify-between">
                <a href="{{ route('admin.employees.index', ['department_id' => $d->id]) }}" class="flex -space-x-2 space-x-reverse">@foreach ($d->users as $u)<x-avatar :user="$u" class="ring-2 ring-card" />@endforeach</a>
                <span class="badge badge-secondary">{{ $d->users_count }} موظف</span>
            </div>
            <div class="card-footer gap-2">
                <x-dialog title="تعديل القسم">
                    <x-slot:trigger><button type="button" class="btn btn-outline btn-sm"><x-icon name="pencil" /> تعديل</button></x-slot:trigger>
                    <form method="POST" action="{{ route('admin.departments.update', $d) }}" class="grid gap-4">@csrf @method('PUT')
                        <x-field label="اسم القسم"><input name="name" class="input" value="{{ $d->name }}" required></x-field>
                        <x-field label="الوصف"><textarea name="description" class="textarea">{{ $d->description }}</textarea></x-field>
                        <button class="btn btn-default">حفظ</button>
                    </form>
                </x-dialog>
                <form method="POST" action="{{ route('admin.departments.destroy', $d) }}" onsubmit="return confirm('حذف القسم؟ لن يُحذف الموظفون.')">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm text-destructive"><x-icon name="trash" /> حذف</button></form>
            </div>
        </div>
    @empty
        <div class="card sm:col-span-3"><x-empty title="لا توجد أقسام" icon="building" /></div>
    @endforelse
</div>
@endsection
