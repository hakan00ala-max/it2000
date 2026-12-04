<?php

namespace App\Support;

/** Unicode-friendly slugs (keeps Persian letters), unique per model. */
class Slug
{
    public static function make(string $text): string
    {
        $t = Mobile::digits(trim($text));
        $t = preg_replace('/[\x{200C}\x{200B}]+/u', '-', $t);   // ZWNJ -> dash
        $t = preg_replace('/[^\p{L}\p{N}]+/u', '-', mb_strtolower($t));

        return trim($t, '-') ?: 'item';
    }

    public static function unique(string $modelClass, string $text, ?int $ignoreId = null, string $column = 'slug'): string
    {
        $base = self::make($text);
        $slug = $base;
        $i = 2;
        while ($modelClass::query()->when(method_exists($modelClass, 'bootSoftDeletes'), fn ($q) => $q->withTrashed())
            ->where($column, $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
