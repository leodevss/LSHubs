<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * "Avalie e ganhe": o cliente avalia a loja no próprio Hub e ganha um
     * cupom (o que o lojista definir). O cupom vale pra qualquer avaliação
     * sincera -- boa ou ruim -- e as avaliações ficam no Hub, não no Google
     * (o Google proíbe dar vantagem em troca de avaliação lá).
     */
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->boolean('reviews_enabled')->default(false);
            $table->string('review_reward', 80)->nullable();
            $table->unsignedSmallInteger('review_reward_days')->default(30);
            $table->boolean('reviews_auto_publish')->default(true);
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 60);
            $table->string('phone', 20);
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->string('status', 12)->default('pending'); // pending | approved | hidden
            $table->string('source', 12)->default('hub');     // hub | chat | link
            $table->string('coupon_code', 20)->nullable();
            $table->timestamp('coupon_expires_at')->nullable();
            $table->timestamp('coupon_used_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'status', 'created_at']);
            $table->index(['tenant_id', 'phone']);
            $table->unique(['tenant_id', 'coupon_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn(['reviews_enabled', 'review_reward', 'review_reward_days', 'reviews_auto_publish']);
        });
    }
};
