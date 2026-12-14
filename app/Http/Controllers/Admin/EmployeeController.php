<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\User;
use App\Tracker\Audit;
use App\Tracker\Notifier;
use App\Tracker\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * إدارة الموظفين (+ صفحة مديري النظام admins).
 * - إنشاء موظف: كلمة مرور يدوية أو مولدة عشوائياً. إن فُعّل "إرسال بيانات الدخول" تُرسل بالبريد.
 * - كلمة المرور المولدة تظهر للمدير مرة واحدة في رسالة النجاح (لا تُخزن نصاً).
 * - تغيير الدور (role) متاح فقط لمدير النظام super_admin.
 * - لا يوجد حذف للموظف (للحفاظ على السجلات التاريخية)؛ يُستخدم "تعطيل".
 */
class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $employees = User::with('department')
            ->when($request->q, fn ($q, $v) => $q->where(fn ($w) => $w->where('name', 'like', "%$v%")->orWhere('email', 'like', "%$v%")->orWhere('job_title', 'like', "%$v%")))
            ->when($request->department_id, fn ($q, $v) => $q->where('department_id', $v))
            ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->status === 'active'))
            ->where('role', 'employee')
            ->orderBy('name')->paginate(25)->withQueryString();

        return view('admin.employees.index', ['employees' => $employees, 'departments' => Department::orderBy('name')->get(), 'adminsPage' => false]);
    }

    public function admins()
    {
        return view('admin.employees.index', [
            'employees' => User::with('department')->whereIn('role', ['admin', 'super_admin'])->orderBy('name')->paginate(50),
            'departments' => Department::orderBy('name')->get(),
            'adminsPage' => true,
        ]);
    }

    public function create(Request $request)
    {
        return view('admin.employees.form', ['employee' => new User(['role' => $request->query('role', 'employee'), 'shift' => 'morning', 'is_active' => true]), 'departments' => Department::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $plain = $request->boolean('generate_password') || ! $request->filled('password') ? Str::password(10, symbols: false) : $request->password;

        $user = new User($data);
        $user->password = $plain;
        $user->save();
        $user->leaveBalance();

        Audit::log('employee.created', $user, 'إضافة موظف: ' . $user->name);

        if ($request->boolean('send_credentials') && Settings::get('send_credentials_email')) {
            Notifier::mail($user, 'بيانات الدخول إلى النظام', "مرحباً {$user->name}\nالبريد: {$user->email}\nكلمة المرور: {$plain}\nيرجى تغيير كلمة المرور بعد أول دخول.", route('login'));
        }

        return redirect()->route($user->isAdmin() ? 'admin.admins' : 'admin.employees.index')
            ->with('success', "تم إنشاء الحساب. كلمة المرور: {$plain} (احفظها الآن، لن تظهر مرة أخرى)");
    }

    public function edit(Request $request, User $employee)
    {
        $this->guardAdminTarget($request, $employee);
        return view('admin.employees.form', ['employee' => $employee, 'departments' => Department::orderBy('name')->get()]);
    }

    public function update(Request $request, User $employee)
    {
        $data = $this->validated($request, $employee);
        $employee->fill($data);
        if ($request->filled('password')) {
            $employee->password = $request->password;
        }
        $changes = array_keys($employee->getDirty());
        $employee->save();
        Audit::log('employee.updated', $employee, 'تعديل بيانات: ' . $employee->name, ['fields' => $changes]);

        return redirect()->route($employee->isAdmin() ? 'admin.admins' : 'admin.employees.index')->with('success', 'تم حفظ التعديلات');
    }

    public function toggle(Request $request, User $employee)
    {
        if ($employee->id === $request->user()->id) {
            return back()->with('error', 'لا يمكنك تعطيل حسابك');
        }
        $this->guardAdminTarget($request, $employee);
        $employee->update(['is_active' => ! $employee->is_active]);
        Audit::log($employee->is_active ? 'employee.activated' : 'employee.deactivated', $employee, ($employee->is_active ? 'تفعيل' : 'تعطيل') . ' حساب ' . $employee->name);

        return back()->with('success', $employee->is_active ? 'تم تفعيل الحساب' : 'تم تعطيل الحساب');
    }

    public function resetPassword(Request $request, User $employee)
    {
        $this->guardAdminTarget($request, $employee);
        $plain = Str::password(10, symbols: false);
        $employee->update(['password' => $plain, 'failed_logins' => 0, 'locked_until' => null]);
        Audit::log('employee.password_reset', $employee, 'إعادة تعيين كلمة مرور ' . $employee->name);

        if ($request->boolean('send')) {
            Notifier::mail($employee, 'تم إعادة تعيين كلمة المرور', "كلمة المرور الجديدة: {$plain}", route('login'));
        }

        return back()->with('success', "كلمة المرور الجديدة لـ {$employee->name}: {$plain}");
    }

    /**
     * حماية حسابات الإدارة: المدير العادي (admin) لا يستطيع تعطيل أو إعادة تعيين كلمة مرور
     * أي حساب إداري (admin أو super_admin). مدير النظام فقط يملك ذلك.
     * (خلل سابق: كان الحظر على super_admin فقط، فيستطيع مدير أخذ حساب مدير آخر)
     */
    private function guardAdminTarget(Request $request, User $target): void
    {
        abort_if($target->isAdmin() && ! $request->user()->isSuperAdmin(), 403, 'إدارة حسابات المديرين لمدير النظام فقط');
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $rules = [
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user?->id)],
            'department_id' => 'nullable|exists:departments,id',
            'job_title' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:30',
            'shift' => 'required|in:morning,evening,both',
            'is_active' => 'boolean',
            'password' => 'nullable|string|min:8',
        ];
        if ($request->user()->isSuperAdmin()) {
            $rules['role'] = 'required|in:employee,admin,super_admin';
        }
        $data = $request->validate($rules, [], ['name' => 'الاسم', 'email' => 'البريد', 'shift' => 'الفترة', 'password' => 'كلمة المرور']);
        unset($data['password']);
        $data['is_active'] = $request->boolean('is_active');
        // مدير غير super لا يستطيع إنشاء/تعديل مدير
        if (! $request->user()->isSuperAdmin()) {
            abort_if($user?->isAdmin(), 403);
            $data['role'] = 'employee';
        }

        return $data;
    }
}
