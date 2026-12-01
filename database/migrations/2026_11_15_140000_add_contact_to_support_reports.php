<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Contato opcional de quem relatou sem estar logado (cliente no Hub, visitante do lshubs.com). */
    public function up(): void
    {
        Schema::table('support_reports', function (Blueprint $table) {
            $table->string('contact', 120)->nullable()->after('user_id');
        });
    }

    public function down(): void
    {
        Schema::table('support_reports', fn (Blueprint $table) => $table->dropColumn('contact'));
    }
};
