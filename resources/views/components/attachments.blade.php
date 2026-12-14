{{-- قائمة مرفقات. الروابط تمر عبر AttachmentController للتحقق من الصلاحية --}}
@props(['items'])
@if ($items->count())
<ul class="grid gap-2">
    @foreach ($items as $a)
        <li><a href="{{ route('attachments.show', $a) }}" target="_blank" class="flex items-center gap-2 text-sm rounded-md border px-3 py-2 hover:bg-accent">
            <x-icon name="paperclip" class="text-muted-foreground" /><span class="truncate">{{ $a->original_name }}</span><span class="ms-auto text-xs text-muted-foreground">{{ $a->humanSize() }}</span>
        </a></li>
    @endforeach
</ul>
@endif
