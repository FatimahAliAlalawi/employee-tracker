{{-- حالة فارغة (Empty) --}}
@props(['title' => 'لا توجد بيانات', 'icon' => 'inbox'])
<div class="flex flex-col items-center justify-center gap-2 py-12 text-center">
    <div class="bg-muted text-muted-foreground flex size-10 items-center justify-center rounded-lg"><x-icon :name="$icon" class="size-5" /></div>
    <p class="font-medium">{{ $title }}</p>
    @if (trim($slot))<p class="muted max-w-sm">{{ $slot }}</p>@endif
</div>
