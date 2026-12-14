@props(['value' => 0])
<div {{ $attributes->merge(['class' => 'progress']) }}><span style="width: {{ max(0, min(100, (int) $value)) }}%"></span></div>
