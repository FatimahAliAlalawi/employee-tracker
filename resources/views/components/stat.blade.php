{{-- بطاقة مؤشر (KPI). href اختياري يجعل البطاقة رابطاً --}}
@props(['label', 'value', 'icon' => null, 'hint' => null, 'href' => null, 'tone' => null])
@php $tag = $href ? 'a' : 'div'; @endphp
<{{ $tag }} @if($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'card gap-2 py-5 hover:shadow-md transition']) }}>
    <div class="px-5 flex items-center justify-between">
        <span class="text-sm text-muted-foreground">{{ $label }}</span>
        @if ($icon)<x-icon :name="$icon" class="size-4 text-muted-foreground" />@endif
    </div>
    <div class="px-5 text-2xl font-semibold tabular-nums @if($tone) text-{{ $tone }} @endif">{{ $value }}</div>
    @if ($hint)<div class="px-5 text-xs text-muted-foreground">{{ $hint }}</div>@endif
</{{ $tag }}>
