{{--
    نافذة منبثقة بنمط shadcn Dialog (Alpine.js).
    <x-dialog title="..." description="...">
        <x-slot:trigger><button type="button" class="btn btn-default">فتح</button></x-slot:trigger>
        ... المحتوى ...
    </x-dialog>
--}}
@props(['title', 'description' => null, 'width' => 'max-w-lg'])
<div x-data="{ open: false }" @keydown.escape.window="open = false" class="inline-block">
    <div @click="open = true">{{ $trigger }}</div>
    <template x-teleport="body">
        <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" dir="rtl">
            <div x-show="open" x-transition.opacity class="fixed inset-0 bg-black/50" @click="open = false"></div>
            <div x-show="open" x-transition class="relative bg-background w-full {{ $width }} rounded-lg border p-6 shadow-lg grid gap-4 max-h-[90vh] overflow-y-auto">
                <div class="grid gap-1.5 pe-6">
                    <h2 class="text-lg leading-none font-semibold">{{ $title }}</h2>
                    @if ($description)<p class="text-muted-foreground text-sm">{{ $description }}</p>@endif
                </div>
                {{ $slot }}
                <button type="button" @click="open = false" class="absolute top-4 end-4 opacity-70 hover:opacity-100"><x-icon name="x" /></button>
            </div>
        </div>
    </template>
</div>
