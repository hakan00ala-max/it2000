<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->string('title');
        });

        Schema::create('permissions', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->string('title');
        });

        Schema::create('role_permission', function (Blueprint $t) {
            $t->foreignId('role_id')->constrained()->cascadeOnDelete();
            $t->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $t->primary(['role_id', 'permission_id']);
        });

        Schema::create('staff_users', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('mobile', 11)->unique();
            $t->string('email')->nullable()->unique();
            $t->string('password');
            $t->foreignId('role_id')->constrained();
            $t->enum('status', ['active', 'disabled'])->default('active');
            $t->boolean('must_change_password')->default(false);
            $t->text('two_factor_secret')->nullable();
            $t->timestamp('two_factor_confirmed_at')->nullable();
            $t->timestamp('last_login_at')->nullable();
            $t->string('last_login_ip', 45)->nullable();
            $t->rememberToken();
            $t->timestamps();
        });

        Schema::create('login_attempts', function (Blueprint $t) {
            $t->id();
            $t->string('identifier')->index();
            $t->string('ip', 45)->nullable();
            $t->boolean('success')->default(false);
            $t->string('user_agent')->nullable();
            $t->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('login_attempts');
        Schema::dropIfExists('staff_users');
        Schema::dropIfExists('role_permission');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
