<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->string('first_name')->nullable();
            $t->string('last_name')->nullable();
            $t->string('mobile', 11)->unique();
            $t->timestamp('mobile_verified_at')->nullable();
            $t->string('email')->nullable();
            $t->enum('status', ['active', 'suspended'])->default('active');
            $t->timestamp('last_activity_at')->nullable();
            $t->rememberToken();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('otp_codes', function (Blueprint $t) {
            $t->id();
            $t->string('mobile', 11)->index();
            $t->string('code_hash');
            $t->enum('purpose', ['login', 'change_mobile'])->default('login');
            $t->timestamp('expires_at');
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->string('ip', 45)->nullable();
            $t->timestamp('used_at')->nullable();
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('addresses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $t->string('receiver_name');
            $t->string('receiver_mobile', 11);
            $t->string('province');
            $t->string('city');
            $t->text('address');
            $t->string('postal_code', 10)->nullable();
            $t->boolean('is_default')->default(false);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('addresses');
        Schema::dropIfExists('otp_codes');
        Schema::dropIfExists('customers');
    }
};
