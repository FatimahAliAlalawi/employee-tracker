{{-- حقل نموذج: عنوان + المحتوى + رسالة خطأ التحقق.  <x-field label="العنوان" name="title"> <input ...> </x-field> --}}
@props(['label' => null, 'name' => null, 'hint' => null])
<div {{ $attributes->merge(['class' => 'grid gap-2 content-start']) }}>
    @if ($label)<label class="label" @if($name) for="{{ $name }}" @endif>{{ $label }}</label>@endif
    {{ $slot }}
    @if ($hint)<p class="text-xs text-muted-foreground">{{ $hint }}</p>@endif
    @if ($name)
        @error($name)<p class="text-xs text-destructive">{{ $message }}</p>@enderror
    @endif
</div>
