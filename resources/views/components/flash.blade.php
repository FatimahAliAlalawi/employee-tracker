{{-- رسائل النجاح والأخطاء العامة (تظهر أعلى كل صفحة) --}}
@if (session('success'))
    <div class="alert alert-success mb-4"><x-icon name="check" class="mt-0.5" /><div>{{ session('success') }}</div></div>
@endif
@if (session('error'))
    <div class="alert alert-destructive mb-4"><x-icon name="alert" class="mt-0.5" /><div>{{ session('error') }}</div></div>
@endif
@if ($errors->any())
    <div class="alert alert-destructive mb-4"><x-icon name="alert" class="mt-0.5" />
        <div><p class="font-medium">يرجى تصحيح الأخطاء التالية:</p><ul class="list-disc ps-5 mt-1">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    </div>
@endif
