<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Hub repaginado (com o Léo): foto de capa e "Nossa história". */
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('hub_cover_path')->nullable()->after('logo_path');
            $table->text('hub_about')->nullable()->after('hub_tagline');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn(['hub_cover_path', 'hub_about']);
        });
    }
};
