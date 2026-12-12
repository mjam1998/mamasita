<?php

return [
    /*
    |--------------------------------------------------------------------------
    | قالب‌های پیامک (sms.ir Verify Templates)
    |--------------------------------------------------------------------------
    | شناسه هر قالب را در پنل sms.ir بسازید و در .env قرار دهید.
    | اگر شناسه‌ای خالی باشد، پیامک مربوطه ارسال نمی‌شود.
    */
    'templates' => [
        'verify_code' => env('SMS_TEMPLATE_VERIFY_CODE'),
        'online_visit_purchase' => env('SMS_TEMPLATE_ONLINE_VISIT_PURCHASE'),
        'online_visit_mama' => env('SMS_TEMPLATE_ONLINE_VISIT_MAMA'),
        'online_visit_admin' => env('SMS_TEMPLATE_ONLINE_VISIT_ADMIN'),
        'doula_purchase' => env('SMS_TEMPLATE_DOULA_PURCHASE'),
        'doula_mama' => env('SMS_TEMPLATE_DOULA_MAMA'),
        'doula_admin' => env('SMS_TEMPLATE_DOULA_ADMIN'),
        'monthly_purchase' => env('SMS_TEMPLATE_MONTHLY_PURCHASE'),
        'monthly_mama' => env('SMS_TEMPLATE_MONTHLY_MAMA'),
        'monthly_admin' => env('SMS_TEMPLATE_MONTHLY_ADMIN'),
        'monthly_call_reminder' => env('SMS_TEMPLATE_MONTHLY_CALL_REMINDER'),
        'course_purchase' => env('SMS_TEMPLATE_COURSE_PURCHASE'),
        'course_admin' => env('SMS_TEMPLATE_COURSE_ADMIN'),
    ],
];
