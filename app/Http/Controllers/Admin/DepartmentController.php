<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Tracker\Audit;
use Illuminate\Http\Request;

/** إدارة الأقسام. حذف قسم لا يحذف موظفيه (department_id يصبح NULL) */
class DepartmentController extends Controller
{
    public function index()
    {
        return view('admin.departments', ['departments' => Department::withCount('users')->with(['users' => fn ($q) => $q->limit(6)])->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $d = Department::create($request->validate(['name' => 'required|string|max:255|unique:departments', 'description' => 'nullable|string|max:1000']));
        Audit::log('department.created', $d, 'إنشاء قسم: ' . $d->name);

        return back()->with('success', 'تم إنشاء القسم');
    }

    public function update(Request $request, Department $department)
    {
        $department->update($request->validate(['name' => 'required|string|max:255|unique:departments,name,' . $department->id, 'description' => 'nullable|string|max:1000']));
        Audit::log('department.updated', $department, 'تعديل قسم: ' . $department->name);

        return back()->with('success', 'تم حفظ القسم');
    }

    public function destroy(Department $department)
    {
        Audit::log('department.deleted', $department, 'حذف قسم: ' . $department->name);
        $department->delete();

        return back()->with('success', 'تم حذف القسم');
    }
}
