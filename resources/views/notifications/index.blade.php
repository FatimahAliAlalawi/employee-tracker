@extends('layouts.app')
@section('title', 'الإشعارات')
@section('content')
<x-page-header title="الإشعارات">
    <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="btn btn-outline"><x-icon name="check" /> تحديد الكل كمقروء</button></form>
</x-page-header>
<div class="card">
    <div class="card-content grid gap-1">
        @forelse ($notifications as $n)
            <a href="{{ route('notifications.open', $n) }}" class="flex gap-3 rounded-md p-3 hover:bg-accent {{ $n->read_at ? 'opacity-70' : '' }}">
                <span class="mt-2 size-2 shrink-0 rounded-full {{ $n->read_at ? 'bg-muted' : 'bg-info' }}"></span>
                <div class="grid gap-0.5"><p class="text-sm font-medium">{{ $n->title }}</p><p class="text-sm text-muted-foreground">{{ $n->body }}</p><p class="text-xs text-muted-foreground">{{ $n->created_at->format('Y-m-d H:i') }} · {{ $n->created_at->diffForHumans() }}</p></div>
            </a>
        @empty
            <x-empty title="لا توجد إشعارات" icon="bell" />
        @endforelse
        <div class="mt-3">{{ $notifications->links() }}</div>
    </div>
</div>
@endsection
