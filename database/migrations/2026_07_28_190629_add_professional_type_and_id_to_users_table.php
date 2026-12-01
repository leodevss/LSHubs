<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Same technique as add_scheduling_to_hub_links_type_enum: SQLite
     * enforces enum() as a CHECK constraint, which can't be widened in
     * place without doctrine/dbal -- rebuild the table instead. Adds
     * `professional` to users.type (Nivel 2.5 -- a professional's own
     * login, scoped to a single Professional's schedule) plus the
     * `professional_id` column that ties that login to its Professional row.
     */
    public function up(): void
    {
        Schema::rename('users', 'users_old');

        DB::statement('DROP INDEX IF EXISTS users_email_unique');
        DB::statement('DROP INDEX IF EXISTS users_type_index');
        DB::statement('DROP INDEX IF EXISTS users_tenant_id_index');
        DB::statement('DROP INDEX IF EXISTS users_professional_id_index');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->enum('type', ['dev', 'admin', 'professional'])->index();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->foreignId('professional_id')->nullable()->constrained()->nullOnDelete();
            $table->rememberToken();
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->nullOnDelete();
        });

        DB::table('users_old')->orderBy('id')->get()->each(function ($user) {
            DB::table('users')->insert((array) $user);
        });

        Schema::dropIfExists('users_old');
    }

    public function down(): void
    {
        Schema::rename('users', 'users_new');

        DB::statement('DROP INDEX IF EXISTS users_email_unique');
        DB::statement('DROP INDEX IF EXISTS users_type_index');
        DB::statement('DROP INDEX IF EXISTS users_tenant_id_index');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->enum('type', ['dev', 'admin'])->index();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->rememberToken();
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->nullOnDelete();
        });

        DB::table('users_new')->where('type', '!=', 'professional')->orderBy('id')->get()->each(function ($user) {
            DB::table('users')->insert((array) collect((array) $user)->except(['professional_id'])->all());
        });

        Schema::dropIfExists('users_new');
    }
};
