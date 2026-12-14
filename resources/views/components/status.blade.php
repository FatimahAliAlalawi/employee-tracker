{{--
    شارة حالة موحّدة لكل النظام.
    <x-status :value="$task->status" />                      حالات المهام
    <x-status :value="$task->priority" kind="priority" />
    <x-status :value="$req->status" kind="request" />
    <x-status :value="$rec->status" kind="attendance" />
    لإضافة حالة جديدة أضفها في المصفوفة $map.
--}}
@props(['value', 'kind' => 'task'])
@php
$map = [
    'task' => ['todo' => ['جديدة', 'secondary'], 'in_progress' => ['قيد التنفيذ', 'info'], 'review' => ['بانتظار المراجعة', 'warning'], 'done' => ['مكتملة', 'success']],
    'priority' => ['low' => ['منخفض', 'secondary'], 'medium' => ['متوسط', 'info'], 'high' => ['مرتفع', 'warning'], 'critical' => ['حرج', 'destructive']],
    'request' => ['pending' => ['قيد المراجعة', 'warning'], 'approved' => ['مقبول', 'success'], 'rejected' => ['مرفوض', 'destructive'], 'cancelled' => ['ملغي', 'secondary'], 'accepted' => ['مقبول', 'success'], 'done' => ['تم', 'success']],
    'attendance' => ['present' => ['منتظم', 'success'], 'late' => ['متأخر', 'warning'], 'early_leave' => ['انصراف مبكر', 'warning'], 'absent' => ['غائب', 'destructive']],
    'issue' => ['open' => ['مفتوحة', 'destructive'], 'in_progress' => ['قيد المعالجة', 'warning'], 'resolved' => ['محلولة', 'success']],
    'project' => ['active' => ['نشط', 'info'], 'completed' => ['مكتمل', 'success'], 'archived' => ['مؤرشف', 'secondary']],
];
[$label, $variant] = $map[$kind][$value] ?? [$value, 'outline'];
@endphp
<span {{ $attributes->merge(['class' => "badge badge-$variant"]) }}>{{ $label }}</span>
