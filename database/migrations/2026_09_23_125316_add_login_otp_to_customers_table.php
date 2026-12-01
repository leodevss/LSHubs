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
            // CPF sozinho não é segredo (aparece em nota fiscal, contrato,
            // vazamento de dados) -- essas colunas guardam um código de 6
            // dígitos, enviado por WhatsApp, que vira a prova real de
            // identidade no login. O código fica com hash (nunca em texto
            // puro), como uma senha de uso único.
            $table->string('login_otp_hash')->nullable()->after('cpf');
            $table->timestamp('login_otp_expires_at')->nullable()->after('login_otp_hash');
            $table->unsignedTinyInteger('login_otp_attempts')->default(0)->after('login_otp_expires_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['login_otp_hash', 'login_otp_expires_at', 'login_otp_attempts']);
        });
    }
};
