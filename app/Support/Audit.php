<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class Audit
{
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
