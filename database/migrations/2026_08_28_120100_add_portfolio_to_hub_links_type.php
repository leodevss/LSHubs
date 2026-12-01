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
     * technique used to add 'scheduling'/'catalog' to this same enum.
     */
    public function up(): void
    {
        Schema::rename('hub_links', 'hub_links_old');

        DB::statement('DROP INDEX IF EXISTS hub_links_type_index');

        Schema::create('hub_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['address', 'quick_quote', 'client_area', 'scheduling', 'catalog', 'portfolio', 'custom'])->index();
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

        // Portfolio is ungated (like address/quick_quote, not a paid module),
        // so every existing tenant gets the button row now -- disabled until
        // they've actually added a photo (Portal\Hub also gates on having at
        // least one active item, same belt-and-suspenders pattern as address).
        $now = now();

        DB::table('tenants')
            ->whereNotIn('id', DB::table('hub_links')->where('type', 'portfolio')->pluck('tenant_id'))
            ->orderBy('id')
            ->get(['id'])
            ->each(function ($tenant) use ($now) {
                DB::table('hub_links')->insert([
                    'tenant_id' => $tenant->id,
                    'type' => 'portfolio',
                    'enabled' => false,
                    'position' => (int) DB::table('hub_links')->where('tenant_id', $tenant->id)->max('position') + 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            });
    }

    public function down(): void
    {
        Schema::rename('hub_links', 'hub_links_new');

        DB::statement('DROP INDEX IF EXISTS hub_links_type_index');

        Schema::create('hub_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['address', 'quick_quote', 'client_area', 'scheduling', 'catalog', 'custom'])->index();
            $table->string('label')->nullable();
            $table->string('url')->nullable();
            $table->text('description')->nullable();
            $table->enum('icon', ['link', 'instagram', 'phone', 'email', 'whatsapp'])->nullable()->default('link');
            $table->boolean('enabled')->default(true);
            $table->integer('position')->default(0);
            $table->timestamps();
        });

        DB::table('hub_links_new')->where('type', '!=', 'portfolio')->orderBy('id')->get()->each(function ($link) {
            DB::table('hub_links')->insert((array) $link);
        });

        Schema::dropIfExists('hub_links_new');
    }
};
