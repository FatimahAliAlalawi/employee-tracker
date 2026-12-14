{{--
    التخطيط الرئيسي (Sidebar layout بنمط shadcn "sidebar-07").
    - القائمة الجانبية تتغير تلقائياً: إذا كان المسار admin.* تظهر قائمة الإدارة، وإلا قائمة الموظف.
    - الشريط العلوي: البحث العام (للإدارة)، الإشعارات وعدادها، الوضع الداكن، الحساب.
    - على الجوال تُفتح القائمة بزر ☰ (Alpine: sidebar).
    الصفحات تستخدم: @extends('layouts.app') ثم @section('title') و @section('content').
--}}
@php
    $user = auth()->user();
    $isAdminArea = request()->routeIs('admin.*');
    $unread = $user->appNotifications()->whereNull('read_at')->count();
    $latestNotifications = $user->appNotifications()->limit(6)->get();
    // عدد الطلبات المعلقة لكل نوع على حدة (يظهر بجانب رابطه في القائمة)
    $pendingByLink = $user->isAdmin() && $isAdminArea ? [
        'admin.requests.index:leave' => \App\Models\LeaveRequest::where('status', 'pending')->count(),
        'admin.requests.index:sick' => \App\Models\SickLeave::where('status', 'pending')->count(),
        'admin.requests.index:permission' => \App\Models\PermissionRequest::where('status', 'pending')->count(),
    ] : [];

    $employeeNav = [
        ['الرئيسية', [
            ['home', 'home', 'الرئيسية'],
            ['attendance.index', 'clock', 'الحضور والانصراف'],
            ['updates.index', 'file-text', 'التحديث اليومي'],
            ['tasks.index', 'list-todo', 'المهام الأسبوعية'],
            ['help.index', 'hand', 'طلب المساعدة'],
            ['responses', 'message', 'ردود الإدارة'],
            ['performance', 'chart', 'مستوى الأداء'],
        ]],
        ['الطلبات', [
            ['requests.index:leave', 'plane', 'الإجازات'],
            ['requests.index:sick', 'heart-pulse', 'الإجازات المرضية'],
            ['requests.index:permission', 'door', 'الاستئذانات'],
        ]],
        ['الحساب', [['account', 'settings', 'إعدادات الحساب']]],
    ];

    $adminNav = [
        ['عام', [
            ['admin.dashboard', 'layout', 'لوحة القيادة'],
            ['admin.attendance.index', 'clock', 'الحضور والانصراف'],
            ['admin.updates.index', 'file-text', 'التحديثات اليومية'],
            ['admin.issues.index', 'alert', 'المشكلات'],
        ]],
        ['المهام', [
            ['admin.tasks.index', 'list-todo', 'متابعة المهام'],
            ['admin.tasks.create', 'plus', 'رفع مهمة جديدة'],
            ['admin.tasks.submitted', 'inbox', 'المهام المرسلة'],
            ['admin.projects.index', 'folder', 'المشاريع'],
            ['admin.team', 'users', 'إدارة الفريق'],
        ]],
        ['الموارد البشرية', [
            ['admin.employees.index', 'user', 'الموظفون'],
            ['admin.departments.index', 'building', 'الأقسام'],
            ['admin.requests.index:leave', 'plane', 'الإجازات السنوية'],
            ['admin.requests.index:sick', 'heart-pulse', 'الإجازات المرضية'],
            ['admin.requests.index:permission', 'door', 'الاستئذانات'],
            ['admin.performance.index', 'trending', 'متابعة الأداء'],
        ]],
        ['التقارير والنظام', [
            ['admin.reports.index', 'chart', 'تقارير المهام'],
            ['admin.audit', 'shield', 'سجل التدقيق'],
            ['admin.settings', 'settings', 'إعدادات النظام'],
        ]],
    ];
    if ($user->isSuperAdmin()) {
        $adminNav[3][1][] = ['admin.admins', 'key', 'مديرو النظام'];
    }
    $nav = $isAdminArea ? $adminNav : $employeeNav;

    // "route:param" ⇒ route('route', 'param')
    $resolve = function ($item) {
        [$name, $param] = array_pad(explode(':', $item), 2, null);
        $url = $param ? route($name, $param) : route($name);
        if ($param) {
            $active = request()->routeIs($name) && request()->route('type') === $param;
        } elseif (str_ends_with($name, '.index')) {
            // صفحة القائمة تبقى نشطة داخل صفحات التفاصيل التابعة لها (مثل tasks.show)
            $active = request()->routeIs(substr($name, 0, -6) . '.*') && ! request()->routeIs('admin.tasks.create', 'admin.tasks.submitted');
        } else {
            $active = request()->routeIs($name);
        }
        return [$url, $active];
    };
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · {{ \App\Tracker\Settings::get('system_name') }}</title>
    <link rel="icon" href="{{ asset('favicon.png') }}" type="image/png">
    <script>if (localStorage.theme === 'dark') document.documentElement.classList.add('dark')</script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-svh" x-data="{ sidebar: false }">
<x-splash />
<div class="flex min-h-svh">
    {{-- ============ القائمة الجانبية ============ --}}
    <div x-show="sidebar" x-cloak class="fixed inset-0 z-30 bg-black/40 lg:hidden" @click="sidebar = false"></div>
    <aside :class="sidebar ? 'translate-x-0' : 'translate-x-full lg:translate-x-0'"
           class="fixed inset-y-0 start-0 z-40 w-64 shrink-0 bg-sidebar text-sidebar-foreground border-e border-sidebar-border flex flex-col transition-transform lg:sticky lg:top-0 lg:h-svh">
        <div class="flex items-center gap-2 h-14 px-4 border-b border-sidebar-border">
            {{-- شعار المعهد (رمز ANT) على مربع أبيض ليبقى واضحاً في الوضع الداكن. الملف: public/images/brand/logo-mark.png --}}
            <div class="flex h-9 w-11 shrink-0 items-center justify-center rounded-lg bg-white ring-1 ring-sidebar-border p-1"><img src="{{ asset('images/brand/logo-mark.png') }}" alt="شعار المعهد" class="max-h-full max-w-full"></div>
            <div class="grid leading-tight">
                <span class="truncate text-sm font-semibold">{{ \App\Tracker\Settings::get('system_name') }}</span>
                <span class="truncate text-xs text-muted-foreground">{{ $isAdminArea ? 'لوحة الإدارة' : 'واجهة الموظف' }}</span>
            </div>
        </div>
        <nav class="flex-1 overflow-y-auto px-2 pb-4">
            @foreach ($nav as [$group, $items])
                <div class="side-group">{{ $group }}</div>
                @foreach ($items as [$route, $icon, $label])
                    @php [$url, $active] = $resolve($route); @endphp
                    <a href="{{ $url }}" class="side-link {{ $active ? 'side-link-active' : '' }}">
                        <x-icon :name="$icon" /><span>{{ $label }}</span>
                        @if (! empty($pendingByLink[$route]))
                            <span class="ms-auto badge badge-default h-5 px-1.5">{{ $pendingByLink[$route] }}</span>
                        @endif
                    </a>
                @endforeach
            @endforeach
        </nav>
        <div class="border-t border-sidebar-border p-2">
            @if ($user->isAdmin())
                <a href="{{ $isAdminArea ? route('home', ['portal' => 1]) : route('admin.dashboard') }}" class="side-link mb-1"><x-icon name="link" />{{ $isAdminArea ? 'واجهة الموظف' : 'لوحة الإدارة' }}</a>
            @endif
            <div class="flex items-center gap-2 rounded-md p-2">
                <x-avatar :user="$user" />
                <div class="grid flex-1 leading-tight min-w-0">
                    <span class="truncate text-sm font-medium">{{ $user->name }}</span>
                    <span class="truncate text-xs text-muted-foreground">{{ $user->email }}</span>
                </div>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button class="btn btn-ghost btn-icon size-8" title="تسجيل الخروج"><x-icon name="logout" /></button>
                </form>
            </div>
        </div>
    </aside>

    {{-- ============ المحتوى ============ --}}
    <div class="flex-1 min-w-0 flex flex-col">
        <header class="sticky top-0 z-20 flex h-14 items-center gap-2 border-b bg-background/95 backdrop-blur px-4">
            <button class="btn btn-ghost btn-icon lg:hidden" @click="sidebar = true"><x-icon name="menu" /></button>
            <div class="text-sm text-muted-foreground hidden sm:block">@yield('title')</div>
            <div class="ms-auto flex items-center gap-1">
                @if ($user->isAdmin())
                    <form action="{{ route('admin.search') }}" class="relative hidden md:block">
                        <x-icon name="search" class="absolute top-2.5 start-2.5 text-muted-foreground" />
                        <input name="q" value="{{ request('q') }}" placeholder="بحث عام..." class="input h-9 w-64 ps-8">
                    </form>
                @endif
                {{-- الإشعارات --}}
                <div x-data="{ open: false }" class="relative" @click.outside="open = false">
                    <button class="btn btn-ghost btn-icon relative" @click="open = !open">
                        <x-icon name="bell" />
                        @if ($unread)<span class="absolute top-0.5 end-0.5 min-w-4 h-4 px-1 ring-2 ring-background rounded-full bg-destructive text-white text-[10px] leading-4 text-center">{{ $unread > 99 ? '99+' : $unread }}</span>@endif
                    </button>
                    <div x-show="open" x-cloak x-transition class="absolute end-0 mt-2 w-80 rounded-md border bg-popover text-popover-foreground shadow-md p-1 z-50">
                        <div class="flex items-center justify-between px-2 py-1.5">
                            <span class="text-sm font-medium">الإشعارات</span>
                            @if ($unread)
                                <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="text-xs text-muted-foreground hover:text-foreground">تحديد الكل كمقروء</button></form>
                            @endif
                        </div>
                        <div class="h-px bg-border -mx-1 my-1"></div>
                        @forelse ($latestNotifications as $n)
                            <a href="{{ route('notifications.open', $n) }}" class="flex gap-2 rounded-sm px-2 py-2 hover:bg-accent">
                                <span class="mt-1.5 size-2 shrink-0 rounded-full {{ $n->read_at ? 'bg-transparent' : 'bg-info' }}"></span>
                                <span class="grid gap-0.5 min-w-0"><span class="text-sm font-medium truncate">{{ $n->title }}</span><span class="text-xs text-muted-foreground truncate">{{ $n->body }}</span><span class="text-[11px] text-muted-foreground">{{ $n->created_at->diffForHumans() }}</span></span>
                            </a>
                        @empty
                            <p class="px-2 py-6 text-center text-sm text-muted-foreground">لا توجد إشعارات</p>
                        @endforelse
                        <div class="h-px bg-border -mx-1 my-1"></div>
                        <a href="{{ route('notifications.index') }}" class="block rounded-sm px-2 py-1.5 text-center text-sm hover:bg-accent">عرض الكل</a>
                    </div>
                </div>
                <button class="btn btn-ghost btn-icon" onclick="tracker.toggleTheme()" title="الوضع الداكن">
                    <x-icon name="moon" class="dark:hidden" /><x-icon name="sun" class="hidden dark:block" />
                </button>
            </div>
        </header>
        <main class="flex-1 p-4 md:p-6 lg:p-8 max-w-7xl w-full mx-auto">
            <x-flash />
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
