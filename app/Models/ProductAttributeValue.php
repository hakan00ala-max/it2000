<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductAttributeValue extends Model
{
    protected $table = 'product_attribute_values';
    public $timestamps = false;
    public $incrementing = false;
    protected $guarded = [];
    public function attribute() { return $this->belongsTo(ProductAttribute::class, 'attribute_id'); }
}
