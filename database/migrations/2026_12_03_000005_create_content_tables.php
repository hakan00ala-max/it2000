<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('article_categories', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
        });

        Schema::create('articles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->nullable()->constrained('article_categories')->nullOnDelete();
            $t->string('title');
            $t->string('slug')->unique();
            $t->text('summary')->nullable();
            $t->longText('body')->nullable();
            $t->string('cover_image')->nullable();
            $t->enum('status', ['draft', 'published', 'archived'])->default('draft');
            $t->timestamp('published_at')->nullable();
            $t->foreignId('author_staff_id')->nullable()->constrained('staff_users')->nullOnDelete();
            $t->unsignedInteger('view_count')->default(0);
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('licenses', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->text('description')->nullable();
            $t->string('image_path')->nullable();
            $t->date('issued_at')->nullable();
            $t->date('expires_at')->nullable();
            $t->string('verification_url')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
            $t->softDeletes();
        });

        // promo banner (top of home page, on/off) + slider/side banners
        Schema::create('banners', function (Blueprint $t) {
            $t->id();
            $t->enum('type', ['promo', 'slider', 'side'])->default('promo');
            $t->string('occasion')->nullable();        // e.g. Black Friday (admin-only label)
            $t->string('text')->nullable();
            $t->string('button_text')->nullable();
            $t->string('button_url')->nullable();
            $t->string('color_theme')->default('dark'); // dark, blue, red, green, purple
            $t->string('image')->nullable();
            $t->timestamp('starts_at')->nullable();
            $t->timestamp('ends_at')->nullable();
            $t->boolean('show_timer')->default(false);
            $t->boolean('is_dismissible')->default(true);
            $t->boolean('is_active')->default(false);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });

        // customer reviews, shown only after staff approval
        Schema::create('product_comments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->string('author_name');
            $t->unsignedTinyInteger('rating')->default(5);
            $t->text('body');
            $t->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $t->text('store_reply')->nullable();
            $t->foreignId('moderated_by')->nullable()->constrained('staff_users')->nullOnDelete();
            $t->timestamp('moderated_at')->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamps();
            $t->index(['product_id', 'status']);
        });

        // hand-picked second-hand goods with their own price and warranty text
        Schema::create('used_items', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->enum('condition', ['like_new', 'clean', 'used'])->default('clean');
            $t->text('description')->nullable();   // expert notes
            $t->unsignedBigInteger('price');       // Toman
            $t->unsignedSmallInteger('warranty_months')->nullable();
            $t->string('warranty_type')->nullable();
            $t->text('warranty_terms')->nullable();
            $t->enum('status', ['active', 'sold', 'hidden'])->default('active');
            $t->timestamp('sold_at')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('used_item_images', function (Blueprint $t) {
            $t->id();
            $t->foreignId('used_item_id')->constrained()->cascadeOnDelete();
            $t->string('path');
            $t->unsignedInteger('sort_order')->default(0);
        });
    }

    public function down(): void
    {
        foreach (['used_item_images', 'used_items', 'product_comments', 'banners', 'licenses', 'articles', 'article_categories'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
