{{-- بطاقة تفاصيل الأداء — تُستخدم في صفحة الموظف وفي لوحة الإدارة. $data من PerformanceService::forUser() --}}
<div class="grid gap-6 lg:grid-cols-3">
    <div class="card">
        <div class="card-header"><div class="card-title">النتيجة الإجمالية</div></div>
        <div class="card-content grid gap-3 justify-items-center py-4">
            <div class="relative size-36">
                <svg viewBox="0 0 36 36" class="size-36 -rotate-90"><circle cx="18" cy="18" r="15.9" fill="none" class="stroke-muted" stroke-width="3"/><circle cx="18" cy="18" r="15.9" fill="none" class="stroke-primary" stroke-width="3" stroke-linecap="round" stroke-dasharray="{{ $data['total'] }} 100"/></svg>
                <div class="absolute inset-0 flex flex-col items-center justify-center"><span class="text-3xl font-semibold tabular-nums">{{ $data['total'] }}</span><span class="text-xs text-muted-foreground">من 100</span></div>
            </div>
            <span class="badge badge-{{ $data['level'][1] }} text-sm px-3 py-1">{{ $data['level'][0] }}</span>
        </div>
    </div>
    <div class="card lg:col-span-2">
        <div class="card-header"><div class="card-title">عناصر التقييم</div></div>
        <div class="card-content grid gap-6">
            <div class="grid gap-2"><div class="flex justify-between text-sm"><span class="font-medium">إنجاز المهام <span class="text-muted-foreground">(50%)</span></span><span class="tabular-nums">{{ $data['tasks'] }}</span></div><x-progress :value="$data['tasks']" />
                <p class="muted">{{ $data['tasks_done'] }} مكتملة من {{ $data['tasks_count'] }} مهمة مستحقة هذا الشهر</p></div>
            <div class="grid gap-2"><div class="flex justify-between text-sm"><span class="font-medium">الاستمرارية والالتزام <span class="text-muted-foreground">(30%)</span></span><span class="tabular-nums">{{ $data['continuity'] }}</span></div><x-progress :value="$data['continuity']" />
                <p class="muted">حضور {{ $data['attendance_days'] }} يوم · تحديثات يومية {{ $data['updates_count'] }} · من {{ $data['work_days'] }} يوم عمل</p></div>
            <div class="grid gap-2"><div class="flex justify-between text-sm"><span class="font-medium">جودة العمل <span class="text-muted-foreground">(20%)</span></span><span class="tabular-nums">{{ $data['quality'] }}</span></div><x-progress :value="$data['quality']" />
                <p class="muted">{{ $data['quality_reviewed'] ? ($data['quality_notes'] ?: 'تم التقييم من الإدارة') : 'لم تقيّم الإدارة الجودة لهذا الشهر بعد' }}</p></div>
        </div>
    </div>
</div>
