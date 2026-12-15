<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'price' => 'integer',
        'cost_price' => 'integer',
        'sale_price' => 'integer',
        'sale_starts_at' => 'datetime',
        'sale_ends_at' => 'datetime',
        'show_sale_timer' => 'boolean',
        'is_sellable' => 'boolean',
        'allow_share' => 'boolean',
        'allow_comments' => 'boolean',
    ];

    // cost_price is only visible to roles that hold the products.view_cost permission
    protected $hidden = ['cost_price'];


    public function attributeValues(): HasMany { return $this->hasMany(\App\Models\ProductAttributeValue::class); }

    public function scopeActive($q) { return $q->where('status', 'active'); }

    /** SQL: is the sale running right now? (works on MariaDB and SQLite) */
    public static function saleSql(): string
    {
        return "(products.sale_price IS NOT NULL AND products.sale_price < products.price AND (products.sale_starts_at IS NULL OR products.sale_starts_at <= ?) AND (products.sale_ends_at IS NULL OR products.sale_ends_at >= ?))";
    }

    public function scopeOnSale($q)
    {
        return $q->whereRaw(self::saleSql(), [now(), now()]);
    }

    /** adds effective_price and on_sale columns for sorting and filtering */
    public function scopeWithEffective($q)
    {
        $s = self::saleSql();

        return $q->select('products.*')
            ->selectRaw("(CASE WHEN $s THEN products.sale_price ELSE products.price END) AS effective_price", [now(), now()])
            ->selectRaw("(CASE WHEN $s THEN 1 ELSE 0 END) AS on_sale", [now(), now()]);
    }

    public function mainImage(): ?string
    {
        $img = $this->relationLoaded('images') ? $this->images : $this->images()->get();

        return ($img->firstWhere('is_main', true) ?? $img->first())?->path;
    }

    public function category(): BelongsTo { return $this->belongsTo(Category::class); }
    public function brand(): BelongsTo { return $this->belongsTo(Brand::class); }
    public function images(): HasMany { return $this->hasMany(ProductImage::class)->orderBy('sort_order'); }
    public function comments(): HasMany { return $this->hasMany(ProductComment::class); }
    public function approvedComments(): HasMany { return $this->comments()->where('status', 'approved')->latest(); }

    /** The sale is active only if a sale price exists and "now" is inside the (optional) window. Always checked server-side. */
    public function hasActiveSale(?\DateTimeInterface $now = null): bool
    {
        $now = $now ? \Illuminate\Support\Carbon::instance($now) : now();

        if (! $this->sale_price || $this->sale_price >= $this->price) {
            return false;
        }
        if ($this->sale_starts_at && $now->lt($this->sale_starts_at)) {
            return false;
        }
        if ($this->sale_ends_at && $now->gt($this->sale_ends_at)) {
            return false;
        }

        return true;
    }

    /** Price the customer actually pays (Toman). */
    public function currentPrice(): int
    {
        return $this->hasActiveSale() ? (int) $this->sale_price : (int) $this->price;
    }

    public function discountPercent(): int
    {
        return $this->hasActiveSale() ? (int) round((1 - $this->sale_price / $this->price) * 100) : 0;
    }

    public function showTimer(): bool
    {
        return $this->hasActiveSale() && $this->show_sale_timer && $this->sale_ends_at !== null;
    }

    /** Quantity a customer can buy now: stock minus other customers' active payment reservations. */
    public function availableStock(): int
    {
        return max(0, (int) $this->stock_quantity - app(\App\Services\StockService::class)->reservedForDisplay((int) $this->id));
    }

    /** Products with sellable stock left (stock minus active reservations), in SQL. */
    public function scopeHasSellableStock($q)
    {
        return $q->whereRaw('products.stock_quantity > '.\App\Services\StockService::reservedSql(), \App\Services\StockService::reservedBindings());
    }

    public function inStock(): bool
    {
        return $this->is_sellable && $this->status === 'active' && $this->stock_quantity > 0 && $this->availableStock() > 0;
    }

    /** Warranty lines for the product page (one item per line). */
    public function warrantyLines(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) $this->warranty_terms))));
    }
}
