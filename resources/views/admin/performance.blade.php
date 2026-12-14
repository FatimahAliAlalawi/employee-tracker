{{-- متابعة الأداء الشهري لكل الموظفين + نافذة إدخال درجة الجودة. ?user=ID يعرض تفاصيل موظف --}}
@extends('layouts.app')
@section('title', 'متابعة الأداء')
@section('content')
<x-page-header title="متابعة الأداء" description="المهام 50% · الاستمرارية 30% · الجودة 20% (الجودة تُدخلها الإدارة)">
    <form><input type="month" name="month" value="{{ $month }}" class="input w-44" onchange="this.form.submit()"></form>
</x-page-header>

@if ($selected)
    <div class="mb-6"><h2 class="font-semibold mb-3">{{ $selected['user']->name }}</h2>@include('partials.performance-card', ['data' => $selected['data']])</div>
@endif

<div class="card py-0">
    <div class="table-wrap"><table class="table">
        <thead><tr><th>#</th><th>الموظف</th><th>المهام</th><th>الاستمرارية</th><th>الجودة</th><th>الإجمالي</th><th>المستوى</th><th></th></tr></thead>
        <tbody>
        @forelse ($rows as $i => $r)
            @php $d = $r['data']; @endphp
            <tr>
                <td class="tabular-nums text-muted-foreground">{{ $i + 1 }}</td>
                <td><a href="{{ route('admin.performance.index', ['month' => $month, 'user' => $r['user']->id]) }}" class="flex items-center gap-2 hover:underline"><x-avatar :user="$r['user']" size="size-7" />{{ $r['user']->name }}</a></td>
                <td class="tabular-nums">{{ $d['tasks'] }} <span class="text-xs text-muted-foreground">({{ $d['tasks_done'] }}/{{ $d['tasks_count'] }})</span></td>
                <td class="tabular-nums">{{ $d['continuity'] }}</td>
                <td class="tabular-nums">{{ $d['quality_reviewed'] ? $d['quality'] : '—' }}</td>
                <td class="w-40"><div class="flex items-center gap-2"><x-progress :value="$d['total']" /><span class="tabular-nums font-medium">{{ $d['total'] }}</span></div></td>
                <td><span class="badge badge-{{ $d['level'][1] }}">{{ $d['level'][0] }}</span></td>
                <td>
                    <x-dialog :title="'تقييم جودة العمل: ' . $r['user']->name" :description="'شهر ' . $month">
                        <x-slot:trigger><button type="button" class="btn btn-outline btn-sm">تقييم الجودة</button></x-slot:trigger>
                        <form method="POST" action="{{ route('admin.performance.review') }}" class="grid gap-4" x-data="{ v: {{ (int) $d['quality'] }} }">@csrf
                            <input type="hidden" name="user_id" value="{{ $r['user']->id }}"><input type="hidden" name="month" value="{{ $month }}">
                            <x-field label="الدرجة (0 - 100)"><div class="flex items-center gap-3"><input type="range" name="quality_score" min="0" max="100" x-model="v" class="flex-1 accent-primary"><span class="w-10 tabular-nums" x-text="v"></span></div></x-field>
                            <x-field label="ملاحظات"><textarea name="notes" class="textarea">{{ $d['quality_notes'] }}</textarea></x-field>
                            <button class="btn btn-default">حفظ</button>
                        </form>
                    </x-dialog>
                </td>
            </tr>
        @empty
            <tr><td colspan="8"><x-empty title="لا يوجد موظفون" /></td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
@endsection
