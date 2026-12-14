{{--
    رفع مهمة جديدة. اختيار أكثر من موظف ⇒ مهمة جماعية (is_shared).
    المسؤول الرئيسي يُختار من بين الأعضاء المحددين (Alpine يعرض فقط المختارين).
--}}
@extends('layouts.app')
@section('title', 'رفع مهمة جديدة')
@section('content')
<x-page-header title="رفع مهمة جديدة" description="أنشئ مهمة فردية أو جماعية وكلّف بها الموظفين" />
<form method="POST" action="{{ route('admin.tasks.store') }}" enctype="multipart/form-data" class="grid gap-6 lg:grid-cols-3"
      x-data="{ q: '', selected: {{ json_encode(array_map('intval', old('members', []))) }}, names: {{ json_encode($users->pluck('name', 'id')) }} }">
    @csrf
    <div class="card lg:col-span-2">
        <div class="card-content grid gap-5">
            <x-field label="عنوان المهمة" name="title"><input name="title" class="input" value="{{ old('title') }}" required></x-field>
            <x-field label="الوصف والتفاصيل" name="description"><textarea name="description" class="textarea min-h-32">{{ old('description') }}</textarea></x-field>
            <div class="grid sm:grid-cols-3 gap-4">
                <x-field label="الأولوية" name="priority"><select name="priority" class="input">@foreach (\App\Models\Task::PRIORITIES as $k => $l)<option value="{{ $k }}" @selected(old('priority', 'medium') === $k)>{{ $l }}</option>@endforeach</select></x-field>
                <x-field label="تاريخ البداية" name="start_date"><input type="date" name="start_date" class="input" value="{{ old('start_date', today()->toDateString()) }}"></x-field>
                <x-field label="تاريخ التسليم" name="due_date"><input type="date" name="due_date" class="input" value="{{ old('due_date', today()->addDays(7)->toDateString()) }}"></x-field>
            </div>
            <x-field label="المشروع (اختياري)" name="project_id"><select name="project_id" class="input"><option value="">— بدون مشروع —</option>@foreach ($projects as $p)<option value="{{ $p->id }}" @selected(old('project_id', $projectId) == $p->id)>{{ $p->name }}</option>@endforeach</select></x-field>
            <x-field label="مرفقات" name="files"><input type="file" name="files[]" multiple class="input h-auto py-1.5"></x-field>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><div class="card-title">الموظفون المسؤولون</div><div class="card-description" x-text="selected.length ? selected.length + ' محدد' + (selected.length > 1 ? ' · مهمة جماعية' : ' · مهمة فردية') : 'اختر موظفاً واحداً على الأقل'"></div></div>
        <div class="card-content grid gap-3">
            <input x-model="q" class="input" placeholder="بحث...">
            <div class="max-h-72 overflow-y-auto grid gap-1 rounded-md border p-1">
                @foreach ($users as $u)
                    <label class="flex items-center gap-2 rounded-sm px-2 py-1.5 hover:bg-accent cursor-pointer" x-show="!q || names[{{ (int) $u->id }}].includes(q)">{{-- الاسم من خريطة names (JSON آمن) وليس داخل نص JS؛ خلل سابق: حقن JavaScript عبر اسم الموظف --}}
                        <input type="checkbox" name="members[]" value="{{ $u->id }}" class="checkbox" x-model.number="selected">
                        <span class="text-sm flex-1">{{ $u->name }}</span><span class="text-xs text-muted-foreground">{{ $u->department?->name }}</span>
                    </label>
                @endforeach
            </div>
            <x-field label="المسؤول الرئيسي" name="owner_id">
                <select name="owner_id" class="input"><option value="">أول موظف محدد</option>
                    <template x-for="id in selected" :key="id"><option :value="id" x-text="names[id]"></option></template>
                </select>
            </x-field>
            <button class="btn btn-default w-full" :disabled="!selected.length"><x-icon name="check" /> إنشاء المهمة وإشعار الفريق</button>
        </div>
    </div>
</form>
@endsection
