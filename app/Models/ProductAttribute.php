<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductAttribute extends Model
{
    protected $table = 'attributes';
    public $timestamps = false;
    protected $guarded = ['id'];
    protected $casts = ['is_filterable' => 'boolean'];
    public function options() { return $this->hasMany(AttributeOption::class, 'attribute_id')->orderBy('sort_order'); }
    public function category() { return $this->belongsTo(Category::class); }
}
