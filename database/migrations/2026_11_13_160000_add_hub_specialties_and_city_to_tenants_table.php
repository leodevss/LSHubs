<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Cabeçalho do Hub repaginado: linha de especialidades e a pílula de cidade. */
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('hub_specialties', 160)->nullable()->after('hub_about');
            $table->string('hub_city', 80)->nullable()->after('hub_specialties');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn(['hub_specialties', 'hub_city']);
        });
    }
};
