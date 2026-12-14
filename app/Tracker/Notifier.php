<?php

namespace App\Tracker;

use App\Mail\TrackerMail;
use App\Models\AppNotification;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * مركز الإشعارات: كل إشعار في النظام يمر من هنا.
 *
 * القنوات:
 *  1) داخلي: دائماً (جدول app_notifications).
 *  2) بريد: إذا $email = true وكان الإعداد notify_email_enabled مفعلاً.
 *  3) واتساب للإدارة: عبر adminWhatsApp() إذا كان whatsapp_enabled مفعلاً.
 *
 * أي فشل في البريد/واتساب يُسجَّل في storage/logs/laravel.log ولا يوقف العملية الأصلية.
 */
class Notifier
{
    /**
     * @param User|iterable<User>|int $users
     */
    public static function send($users, string $title, ?string $body = null, ?string $url = null, string $type = 'general', bool $email = false): void
    {
        foreach (self::normalize($users) as $user) {
            if (! $user || ! $user->is_active) {
                continue;
            }

            AppNotification::create([
                'user_id' => $user->id,
                'type' => $type,
                'title' => $title,
                'body' => $body,
                'url' => $url,
            ]);

            if ($email && Settings::get('notify_email_enabled')) {
                self::mail($user, $title, $body ?? '', $url);
            }
        }
    }

    /** إشعار جميع المديرين النشطين (+ واتساب إن كان مفعلاً) */
    public static function admins(string $title, ?string $body = null, ?string $url = null, string $type = 'general', bool $whatsapp = false): void
    {
        $admins = User::whereIn('role', ['admin', 'super_admin'])->where('is_active', true)->get();
        self::send($admins, $title, $body, $url, $type);

        if ($whatsapp) {
            WhatsApp::notifyAdmin($title . ($body ? ' - ' . $body : ''));
        }
    }

    public static function mail(User $user, string $subject, string $body, ?string $url = null): void
    {
        try {
            Mail::to($user->email)->send(new TrackerMail($subject, $body, $url));
        } catch (\Throwable $e) {
            Log::warning('Tracker mail failed', ['user' => $user->id, 'error' => $e->getMessage()]);
        }
    }

    private static function normalize($users): Collection
    {
        if ($users instanceof User) {
            return collect([$users]);
        }
        if (is_int($users)) {
            return collect([User::find($users)]);
        }

        return collect($users);
    }
}
