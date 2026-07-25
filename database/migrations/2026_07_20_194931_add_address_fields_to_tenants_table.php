<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('address_line')->nullable()->after('whatsapp_sender_number');
            $table->string('address_city')->nullable()->after('address_line');
            $table->string('address_state', 2)->nullable()->after('address_city');
            $table->string('address_zip')->nullable()->after('address_state');
            $table->decimal('latitude', 10, 7)->nullable()->after('address_zip');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn([
                'address_line', 'address_city', 'address_state', 'address_zip', 'latitude', 'longitude',
            ]);
        });
    }
};
