{{-- رأس الصفحة: العنوان + الوصف + أزرار في الطرف الآخر (slot) --}}
@props(['title', 'description' => null])
<div class="flex flex-wrap items-end justify-between gap-4 mb-6">
    <div class="space-y-1">
        <h1 class="text-2xl font-semibold tracking-tight">{{ $title }}</h1>
        @if ($description)<p class="text-muted-foreground text-sm">{{ $description }}</p>@endif
    </div>
    <div class="flex flex-wrap items-center gap-2">{{ $slot }}</div>
</div>
