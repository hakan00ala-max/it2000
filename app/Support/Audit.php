<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class Audit
{
    /** Persian names for actions shown in the activity log (others show their code). */
    public const LABELS = [
        'payments_paused' => 'قطع پرداخت آنلاین', 'payments_resumed' => 'وصل دوباره پرداخت آنلاین',
        'maintenance_on' => 'بستن سایت (به‌روزرسانی)', 'maintenance_off' => 'باز کردن سایت',
        'impersonate_start' => 'ورود به جای کاربر', 'impersonate_stop' => 'پایان ورود به جای کاربر',
    ];

    public static function log(string $action, ?int $staffId = null, ?string $subjectType = null, ?int $subjectId = null, ?array $old = null, ?array $new = null): void
    {
        // done while an admin acts as someone else: name the real admin too
        $imp = request()->hasSession() ? Impersonation::current() : null;
        if ($imp && ! str_starts_with($action, 'impersonate_')) {
            $new = ($new ?? []) + ['impersonated_by' => $imp['by_name'].' (#'.$imp['by'].')'];
        }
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
