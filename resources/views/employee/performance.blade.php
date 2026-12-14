{{-- مستوى الأداء الشهري. الحساب في App\Tracker\PerformanceService (راجع التعليقات هناك للمعادلة) --}}
@extends('layouts.app')
{{-- ملاحظة: الألوان تأتي من متغيرات الهوية في app.css ولا تُكتب هنا مباشرة --}}
@section('title', 'مستوى الأداء')
@section('content')
<x-page-header title="مستوى الأداء" description="التقييم الشهري: المهام 50% · الاستمرارية 30% · الجودة 20%">
    <form><input type="month" name="month" value="{{ $month }}" class="input w-44" onchange="this.form.submit()"></form>
</x-page-header>
@include('partials.performance-card', ['data' => $data])
@endsection
