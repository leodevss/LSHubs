<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            // Required by Asaas's negativacao (Serasa) endpoint, which needs
            // a full structured address -- address_line alone ("Rua X, 123")
            // isn't split into these pieces.
            $table->string('address_number')->nullable()->after('address_line');
            $table->string('address_neighborhood')->nullable()->after('address_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['address_number', 'address_neighborhood']);
        });
    }
};
