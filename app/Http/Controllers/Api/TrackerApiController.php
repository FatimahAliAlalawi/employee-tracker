<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\Task;
use App\Models\User;
use App\Tracker\AttendanceService;
use App\Tracker\TaskService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * REST API (JSON). المسارات في routes/api.php.
 * POST /api/token  {email, password, device}  ⇒ {token}
 * ثم أرسل: Authorization: Bearer {token}
 */
class TrackerApiController extends Controller
{
    public function token(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required', 'device' => 'nullable|string|max:60']);
        $user = User::where('email', $data['email'])->first();
        if ($user?->locked_until?->isFuture()) {
            throw ValidationException::withMessages(['email' => 'الحساب مقفل مؤقتاً']);
        }
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            $user?->registerFailedLogin(); // نفس القفل المستخدم في دخول الويب
            throw ValidationException::withMessages(['email' => 'بيانات الدخول غير صحيحة']);
        }
        if (! $user->is_active) {
            throw ValidationException::withMessages(['email' => 'الحساب معطل']);
        }
        $user->update(['failed_logins' => 0, 'last_login_at' => now()]);
        \App\Tracker\Audit::log('auth.api_token', $user, 'إنشاء توكن API');

        return ['token' => $user->createToken($data['device'] ?? 'api')->plainTextToken];
    }

    public function me(Request $request)
    {
        return $request->user()->load('department');
    }

    public function tasks(Request $request)
    {
        return Task::forUser($request->user()->id)->with(['project:id,name', 'owner:id,name'])
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->latest()->paginate(50);
    }

    public function updateTask(Request $request, Task $task)
    {
        abort_unless($request->user()->isAdmin() || $task->members()->where('users.id', $request->user()->id)->exists(), 403);
        $data = $request->validate(['status' => 'nullable|in:todo,in_progress,review,done', 'progress' => 'nullable|integer|min:0|max:100']);
        return TaskService::change($task, TaskService::employeeChanges($task, $data, $request->user()));
    }

    public function attendance(Request $request)
    {
        return AttendanceRecord::where('user_id', $request->user()->id)->whereDate('date', '>=', today()->subDays(30))->orderByDesc('date')->get();
    }

    public function checkIn(Request $request, AttendanceService $s)
    {
        $d = $request->validate(['lat' => 'nullable|numeric', 'lng' => 'nullable|numeric']);

        return $s->checkIn($request->user(), $d['lat'] ?? null, $d['lng'] ?? null, $request->ip());
    }

    public function checkOut(Request $request, AttendanceService $s)
    {
        $d = $request->validate(['lat' => 'nullable|numeric', 'lng' => 'nullable|numeric']);

        return $s->checkOut($request->user(), $d['lat'] ?? null, $d['lng'] ?? null, $request->ip());
    }

    public function notifications(Request $request)
    {
        return [
            'unread' => $request->user()->appNotifications()->whereNull('read_at')->count(),
            'items' => $request->user()->appNotifications()->limit(30)->get(),
        ];
    }
}
