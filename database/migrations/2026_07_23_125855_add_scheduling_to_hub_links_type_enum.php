<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * SQLite enforces enum() as a CHECK constraint, which can't be altered
     * in place without doctrine/dbal -- rebuild the table instead, same
     * technique the original hub_links migration used for its backfill.
     */
    public function up(): void
    {
        Schema::rename('hub_links', 'hub_links_old');

        // SQLite index names are global, not per-table -- renaming the
        // table doesn't rename its indexes, so the old "hub_links_type_index"
        // would collide with the one the new table below is about to create.
        DB::statement('DROP INDEX IF EXISTS hub_links_type_index');

        Schema::create('hub_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['address', 'quick_quote', 'client_area', 'scheduling', 'custom'])->index();
            $table->string('label')->nullable();
            $table->string('url')->nullable();
            $table->text('description')->nullable();
            $table->enum('icon', ['link', 'instagram', 'phone', 'email', 'whatsapp'])->nullable()->default('link');
            $table->boolean('enabled')->default(true);
            $table->integer('position')->default(0);
            $table->timestamps();
        });

        DB::table('hub_links_old')->orderBy('id')->get()->each(function ($link) {
            DB::table('hub_links')->insert((array) $link);
        });

        Schema::dropIfExists('hub_links_old');
    }

    public function down(): void
    {
        Schema::rename('hub_links', 'hub_links_new');

        DB::statement('DROP INDEX IF EXISTS hub_links_type_index');

        Schema::create('hub_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['address', 'quick_quote', 'client_area', 'custom'])->index();
            $table->string('label')->nullable();
            $table->string('url')->nullable();
            $table->text('description')->nullable();
            $table->enum('icon', ['link', 'instagram', 'phone', 'email', 'whatsapp'])->nullable()->default('link');
            $table->boolean('enabled')->default(true);
            $table->integer('position')->default(0);
            $table->timestamps();
        });

        DB::table('hub_links_new')->where('type', '!=', 'scheduling')->orderBy('id')->get()->each(function ($link) {
            DB::table('hub_links')->insert((array) $link);
        });

        Schema::dropIfExists('hub_links_new');
    }
};
