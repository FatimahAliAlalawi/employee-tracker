<?php

namespace App\Mail;

use App\Tracker\Settings;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * رسالة بريد عامة للنظام (بيانات الدخول، التذكيرات، التنبيهات).
 * القالب: resources/views/mail/tracker.blade.php
 * إعدادات SMTP في ملف .env (MAIL_MAILER, MAIL_HOST, ...). محلياً MAIL_MAILER=log يكتب الرسائل في storage/logs.
 */
class TrackerMail extends Mailable
{
    use Queueable;

    public function __construct(public string $subjectLine, public string $body, public ?string $url = null)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine . ' - ' . Settings::get('system_name'));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.tracker');
    }
}
