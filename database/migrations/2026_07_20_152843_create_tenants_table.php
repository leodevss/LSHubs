<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('subdomain')->unique();
            $table->string('custom_domain')->nullable()->unique();
            $table->timestamp('custom_domain_verified_at')->nullable();
            $table->enum('status', ['active', 'suspended'])->default('active')->index();
            $table->enum('plan_tier', ['standard', 'premium'])->default('standard');
            $table->text('asaas_api_key')->nullable();
            $table->string('whatsapp_sender_number')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
