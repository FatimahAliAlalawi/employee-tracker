<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Tracker\Audit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * إنشاء حساب "مدير النظام" الأول على الخادم (بدون أي بيانات تجريبية).
 *
 *   php artisan tracker:create-admin
 *
 * يسأل عن الاسم والبريد وكلمة المرور (كلمة المرور لا تظهر أثناء الكتابة).
 * يمكن تمريرها مباشرة: php artisan tracker:create-admin --name="..." --email="..."
 * إذا كان البريد موجوداً يُرقّى الحساب إلى مدير نظام وتُغيّر كلمة مروره.
 */
class CreateAdmin extends Command
{
    protected $signature = 'tracker:create-admin {--name=} {--email=}';
    protected $description = 'إنشاء حساب مدير النظام الأول';

    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('الاسم الكامل');
        $email = $this->option('email') ?: $this->ask('البريد الإلكتروني');
        $password = $this->secret('كلمة المرور (8 أحرف على الأقل، حروف وأرقام)');
        $confirm = $this->secret('تأكيد كلمة المرور');

        $v = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $confirm],
            ['name' => 'required|string|max:255', 'email' => 'required|email', 'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()]]
        );
        if ($v->fails()) {
            foreach ($v->errors()->all() as $e) {
                $this->error($e);
            }

            return self::FAILURE;
        }

        $user = User::firstOrNew(['email' => $email]);
        $user->fill(['name' => $name, 'role' => 'super_admin', 'is_active' => true, 'shift' => $user->shift ?? 'morning']);
        $user->password = $password;
        $user->failed_logins = 0;
        $user->locked_until = null;
        $user->save();

        Audit::log('employee.created', $user, 'إنشاء/ترقية مدير النظام من سطر الأوامر');
        $this->info("تم: {$email} أصبح مدير النظام. ادخل من /login");

        return self::SUCCESS;
    }
}
