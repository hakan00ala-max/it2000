<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Articles: markdown body, SEO fields and a free-text author name.
 * Only adds nullable / defaulted columns, so existing articles stay as they are.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $t) {
            $t->string('body_format', 10)->default('text')->after('body');
            $t->string('author_name', 120)->nullable()->after('author_staff_id');
            $t->string('meta_title', 200)->nullable()->after('summary');
            $t->string('meta_description', 300)->nullable()->after('meta_title');
            $t->string('focus_keyword', 120)->nullable()->after('meta_description');
            $t->text('keywords')->nullable()->after('focus_keyword');
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $t) {
            $t->dropColumn(['body_format', 'author_name', 'meta_title', 'meta_description', 'focus_keyword', 'keywords']);
        });
    }
};
