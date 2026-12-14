@props(['user', 'size' => 'size-8'])
<span {{ $attributes->merge(['class' => "$size bg-muted text-foreground inline-flex shrink-0 items-center justify-center rounded-full text-xs font-medium"]) }} title="{{ $user?->name }}">{{ $user?->initials() }}</span>
