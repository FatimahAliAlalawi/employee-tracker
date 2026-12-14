{{-- ردود الإدارة: كل تعليقات المديرين على تحديثات الموظف ومهامه --}}
@extends('layouts.app')
@section('title', 'ردود الإدارة')
@section('content')
<x-page-header title="ردود الإدارة" description="ملاحظات الإدارة على تحديثاتك ومهامك" />
<div class="card">
    <div class="card-content grid gap-1">
        @forelse ($items as $i)
            <a href="{{ $i['url'] }}" class="flex gap-3 rounded-md p-3 hover:bg-accent">
                <div class="bg-muted flex size-9 shrink-0 items-center justify-center rounded-full"><x-icon name="message" /></div>
                <div class="grid gap-1 min-w-0">
                    <p class="text-sm"><span class="font-medium">{{ $i['by'] }}</span> <span class="badge badge-outline">{{ $i['type'] }}</span> <span class="text-muted-foreground">{{ $i['ref'] }}</span></p>
                    <p class="text-sm whitespace-pre-line">{{ $i['body'] }}</p>
                    <p class="text-xs text-muted-foreground">{{ $i['at']->diffForHumans() }}</p>
                </div>
            </a>
        @empty
            <x-empty title="لا توجد ردود" icon="message" />
        @endforelse
    </div>
</div>
@endsection
