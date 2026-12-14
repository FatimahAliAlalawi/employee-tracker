<?php

/*
 * رسائل التحقق بالعربية (مختصرة للقواعد المستخدمة في النظام).
 * أسماء الحقول تُمرر من الكنترولر كمعامل ثالث في validate().
 */
return [
    'required' => 'حقل :attribute مطلوب.',
    'required_if' => 'حقل :attribute مطلوب.',
    'email' => 'حقل :attribute يجب أن يكون بريداً إلكترونياً صحيحاً.',
    'unique' => ':attribute مستخدم مسبقاً.',
    'exists' => 'قيمة :attribute غير صحيحة.',
    'in' => 'قيمة :attribute غير صحيحة.',
    'not_in' => 'قيمة :attribute غير مسموحة.',
    'confirmed' => 'تأكيد :attribute غير مطابق.',
    'current_password' => 'كلمة المرور الحالية غير صحيحة.',
    'date' => ':attribute ليس تاريخاً صحيحاً.',
    'date_format' => ':attribute لا يطابق الصيغة :format.',
    'after' => ':attribute يجب أن يكون بعد :date.',
    'after_or_equal' => ':attribute يجب أن يكون في أو بعد :date.',
    'boolean' => 'قيمة :attribute غير صحيحة.',
    'integer' => ':attribute يجب أن يكون رقماً صحيحاً.',
    'numeric' => ':attribute يجب أن يكون رقماً.',
    'between' => ['numeric' => ':attribute يجب أن يكون بين :min و :max.'],
    'array' => ':attribute يجب أن يكون قائمة.',
    'file' => ':attribute يجب أن يكون ملفاً.',
    'mimes' => ':attribute يجب أن يكون من نوع: :values.',
    'uploaded' => 'فشل رفع :attribute (قد يكون الحجم أكبر من المسموح في الخادم).',
    'min' => ['string' => ':attribute يجب ألا يقل عن :min أحرف.', 'numeric' => ':attribute يجب ألا يقل عن :min.', 'array' => 'اختر :min على الأقل في :attribute.', 'file' => ':attribute يجب ألا يقل عن :min كيلوبايت.'],
    'max' => ['string' => ':attribute يجب ألا يزيد عن :max حرف.', 'numeric' => ':attribute يجب ألا يزيد عن :max.', 'array' => ':attribute يجب ألا يزيد عن :max عنصر.', 'file' => 'حجم :attribute يجب ألا يتجاوز :max كيلوبايت.'],
    'string' => ':attribute يجب أن يكون نصاً.',
    'password' => [
        'letters' => ':attribute يجب أن يحتوي حرفاً واحداً على الأقل.',
        'numbers' => ':attribute يجب أن يحتوي رقماً واحداً على الأقل.',
        'mixed' => ':attribute يجب أن يحتوي حروفاً كبيرة وصغيرة.',
        'symbols' => ':attribute يجب أن يحتوي رمزاً.',
        'uncompromised' => ':attribute ظهر في تسريب بيانات، اختر غيره.',
    ],
    'attributes' => [
        'email' => 'البريد الإلكتروني', 'password' => 'كلمة المرور', 'name' => 'الاسم', 'title' => 'العنوان',
        'description' => 'الوصف', 'reason' => 'السبب', 'body' => 'النص', 'note' => 'الملاحظة', 'status' => 'الحالة',
        'priority' => 'الأولوية', 'start_date' => 'تاريخ البداية', 'end_date' => 'تاريخ النهاية', 'files' => 'المرفقات',
    ],
];
