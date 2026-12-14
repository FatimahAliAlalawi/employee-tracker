<?php

namespace App\Tracker;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * تكامل WhatsApp Business Cloud API (Meta).
 *
 * المتطلبات من لوحة Meta for Developers:
 *  - whatsapp_token     : Permanent access token
 *  - whatsapp_phone_id  : Phone number ID (وليس رقم الهاتف نفسه)
 *  - whatsapp_template  : اسم قالب معتمد يحتوي متغيراً واحداً {{1}} في النص
 *  - whatsapp_admin_number : رقم الإدارة بصيغة دولية بدون + (مثال 9665XXXXXXXX)
 *
 * عند الفشل راجع storage/logs/laravel.log وابحث عن "WhatsApp".
 */
class WhatsApp
{
    public static function notifyAdmin(string $text): bool
    {
        $to = Settings::get('whatsapp_admin_number');

        return $to ? self::sendTemplate($to, $text) : false;
    }

    public static function sendTemplate(string $to, string $text): bool
    {
        if (! Settings::get('whatsapp_enabled') || ! Settings::get('whatsapp_token') || ! Settings::get('whatsapp_phone_id')) {
            return false;
        }

        try {
            $res = Http::withToken(Settings::get('whatsapp_token'))
                ->timeout(10)
                ->post('https://graph.facebook.com/v21.0/' . Settings::get('whatsapp_phone_id') . '/messages', [
                    'messaging_product' => 'whatsapp',
                    'to' => preg_replace('/\D/', '', $to),
                    'type' => 'template',
                    'template' => [
                        'name' => Settings::get('whatsapp_template'),
                        'language' => ['code' => Settings::get('whatsapp_lang', 'ar')],
                        'components' => [[
                            'type' => 'body',
                            'parameters' => [['type' => 'text', 'text' => mb_substr($text, 0, 1000)]],
                        ]],
                    ],
                ]);

            if ($res->failed()) {
                Log::warning('WhatsApp send failed', ['status' => $res->status(), 'body' => $res->body()]);
            }

            return $res->successful();
        } catch (\Throwable $e) {
            Log::warning('WhatsApp exception', ['error' => $e->getMessage()]);

            return false;
        }
    }
}
