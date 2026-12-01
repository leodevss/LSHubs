<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('complemento')->nullable()->after('address_number');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('delivery_complement')->nullable()->after('delivery_address_number');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn('complemento');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('delivery_complement');
        });
    }
};
