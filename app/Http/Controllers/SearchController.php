<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;

/** البحث العام في لوحة الإدارة (موظفون، مهام، مشاريع) */
class SearchController extends Controller
{
    public function __invoke(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $results = ['employees' => collect(), 'tasks' => collect(), 'projects' => collect()];

        if (mb_strlen($q) >= 2) {
            $like = '%' . $q . '%';
            // المدير العادي لا يرى حسابات الإدارة (لا يملك صلاحية فتحها)
            $results['employees'] = User::where(fn ($q) => $q->where('name', 'like', $like)->orWhere('email', 'like', $like))
                ->when(! $request->user()->isSuperAdmin(), fn ($q) => $q->where('role', 'employee'))
                ->limit(10)->get();
            $results['tasks'] = Task::where('title', 'like', $like)->orWhere('description', 'like', $like)->limit(15)->get();
            $results['projects'] = Project::where('name', 'like', $like)->limit(10)->get();
        }

        return view('admin.search', compact('q', 'results'));
    }
}
