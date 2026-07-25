<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hub_module_settings', function (Blueprint $table) {
            $table->string('background_color', 7)->default('#0a0a0b');
            $table->string('button_color', 7)->default('#f5f5f5');
            $table->json('button_order')->default('["address","quick_quote","client_area"]');
        });
    }

    public function down(): void
    {
        Schema::table('hub_module_settings', function (Blueprint $table) {
            $table->dropColumn(['background_color', 'button_color', 'button_order']);
        });
    }
};
