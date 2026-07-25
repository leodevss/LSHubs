<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hub_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['address', 'quick_quote', 'client_area', 'custom'])->index();
            $table->string('label')->nullable();
            $table->string('url')->nullable();
            $table->enum('icon', ['link', 'instagram', 'phone', 'email', 'whatsapp'])->nullable()->default('link');
            $table->boolean('enabled')->default(true);
            $table->integer('position')->default(0);
            $table->timestamps();
        });

        // Backfill: the 3 built-in modules become rows in this table, one
        // per existing hub_module_settings row, preserving their old
        // enabled flag and their old position from button_order.
        $now = now();

        DB::table('hub_module_settings')->select('tenant_id', 'address_button_enabled', 'quick_quote_button_enabled', 'client_area_enabled', 'button_order')
            ->orderBy('id')
            ->get()
            ->each(function ($settings) use ($now) {
                $order = json_decode($settings->button_order ?? '[]', true) ?: ['address', 'quick_quote', 'client_area'];
                $enabledMap = [
                    'address' => (bool) $settings->address_button_enabled,
                    'quick_quote' => (bool) $settings->quick_quote_button_enabled,
                    'client_area' => (bool) $settings->client_area_enabled,
                ];

                foreach ($order as $position => $type) {
                    if (! array_key_exists($type, $enabledMap)) {
                        continue;
                    }

                    DB::table('hub_links')->insert([
                        'tenant_id' => $settings->tenant_id,
                        'type' => $type,
                        'label' => null,
                        'url' => null,
                        'icon' => 'link',
                        'enabled' => $enabledMap[$type],
                        'position' => $position,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            });

        Schema::table('hub_module_settings', function (Blueprint $table) {
            $table->dropColumn([
                'address_button_enabled', 'quick_quote_button_enabled', 'client_area_enabled', 'button_order',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('hub_module_settings', function (Blueprint $table) {
            $table->boolean('address_button_enabled')->default(false);
            $table->boolean('quick_quote_button_enabled')->default(false);
            $table->boolean('client_area_enabled')->default(false);
            $table->json('button_order')->default('["address","quick_quote","client_area"]');
        });

        Schema::dropIfExists('hub_links');
    }
};
