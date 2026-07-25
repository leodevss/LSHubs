<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->date('contract_started_at')->nullable()->after('contract_path');
            $table->date('contract_ends_at')->nullable()->after('contract_started_at');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['contract_started_at', 'contract_ends_at']);
        });
    }
};
