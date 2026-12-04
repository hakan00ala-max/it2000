<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();
            $t->text('value')->nullable();
            $t->string('group')->default('general');
            $t->boolean('is_encrypted')->default(false); // SMS key, Telegram token ...
            $t->timestamps();
        });

        // storefront menu items that can be shown / hidden from the admin panel
        Schema::create('menu_items', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('url');
            $t->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $t->boolean('is_visible')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('message_templates', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->string('channel')->default('sms');
            $t->text('body');
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('message_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->string('template_code')->nullable();
            $t->string('channel')->default('sms');
            $t->string('to');
            $t->text('body');
            $t->string('status')->default('queued');
            $t->text('provider_response')->nullable();
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('staff_id')->nullable()->constrained('staff_users')->nullOnDelete();
            $t->string('action')->index();
            $t->string('subject_type')->nullable();
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->json('old_values')->nullable();
            $t->json('new_values')->nullable();
            $t->string('ip', 45)->nullable();
            $t->string('user_agent')->nullable();
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('page_views', function (Blueprint $t) {
            $t->id();
            $t->string('path');
            $t->string('page_type')->nullable();
            $t->unsignedBigInteger('entity_id')->nullable();
            $t->string('visitor_token')->index();
            $t->string('referrer_source')->nullable();
            $t->string('ip', 45)->nullable();
            $t->string('device_type')->nullable();
            $t->string('os')->nullable();
            $t->string('browser')->nullable();
            $t->timestamp('created_at')->nullable()->index();
        });

        Schema::create('click_events', function (Blueprint $t) {
            $t->id();
            $t->string('event');
            $t->string('page_path')->nullable();
            $t->string('visitor_token')->nullable();
            $t->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['click_events', 'page_views', 'audit_logs', 'message_logs', 'message_templates', 'menu_items', 'settings'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
