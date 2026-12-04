<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductComment extends Model
{
    protected $fillable = ['product_id', 'customer_id', 'author_name', 'rating', 'body', 'ip'];

    protected $casts = ['moderated_at' => 'datetime'];

    public function product(): BelongsTo { return $this->belongsTo(Product::class); }

    public function approve(StaffUser $staff): void
    {
        $this->update(['status' => 'approved', 'moderated_by' => $staff->id, 'moderated_at' => now()]);
    }

    public function reject(StaffUser $staff): void
    {
        $this->update(['status' => 'rejected', 'moderated_by' => $staff->id, 'moderated_at' => now()]);
    }
}
