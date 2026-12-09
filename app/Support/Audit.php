<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class Audit
{
    /** Persian names for actions shown in the activity log (others show their code). */
    public const LABELS = [
        'payments_paused' => 'قطع پرداخت آنلاین', 'payments_resumed' => 'وصل دوباره پرداخت آنلاین',
        'maintenance_on' => 'بستن سایت (به‌روزرسانی)', 'maintenance_off' => 'باز کردن سایت',
        'impersonate_staff_start' => 'ورود به‌جای کارمند', 'impersonate_staff_stop' => 'پایان ورود به‌جای کارمند',
        'impersonate_customer_start' => 'ورود به‌جای مشتری', 'impersonate_customer_stop' => 'پایان ورود به‌جای مشتری',
        'impersonate_denied' => 'رد ورود به‌جای کاربر', 'login_success' => 'ورود به پنل', 'login_failed' => 'ورود ناموفق', 'logout' => 'خروج',
    ];

    public static function log(string $action, ?int $staffId = null, ?string $subjectType = null, ?int $subjectId = null, ?array $old = null, ?array $new = null): void
    {
        DB::table('audit_logs')->insert([
            'staff_id' => $staffId,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'old_values' => $old ? json_encode($old, JSON_UNESCAPED_UNICODE) : null,
            'new_values' => $new ? json_encode($new, JSON_UNESCAPED_UNICODE) : null,
            'ip' => request()->ip(),
            'user_agent' => substr((string) request()->userAgent(), 0, 250),
            'created_at' => now(),
        ]);
    }
}
