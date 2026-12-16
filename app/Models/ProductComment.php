<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductComment extends Model
{
    protected $fillable = ['product_id', 'customer_id', 'author_name', 'rating', 'body', 'ip'];

    protected $casts = ['moderated_at' => 'datetime'];

    public function product(): BelongsTo { return $this->belongsTo(Product::class); }

    /** Moderation fields are not mass-assignable (the storefront creates comments), so they are set with forceFill. */
    public function approve(?StaffUser $staff, ?string $reply = null): void
    {
        $this->moderate('approved', $staff, $reply);
    }

    public function reject(?StaffUser $staff, ?string $reply = null): void
    {
        $this->moderate('rejected', $staff, $reply);
    }

    private function moderate(string $status, ?StaffUser $staff, ?string $reply): void
    {
        $reply = $reply !== null ? trim(strip_tags($reply)) : '';
        $this->forceFill(['status' => $status, 'store_reply' => $reply !== '' ? $reply : null, 'moderated_by' => $staff?->id, 'moderated_at' => now()])->save();
    }
}
