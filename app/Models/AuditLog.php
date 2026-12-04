<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    public $timestamps = false;
    protected $guarded = ['id'];
    protected $casts = ['created_at' => 'datetime', 'old_values' => 'array', 'new_values' => 'array'];
    public function staff() { return $this->belongsTo(StaffUser::class, 'staff_id'); }
}
