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
     * technique used for every previous hub_links enum change.
     *
     * Every built-in type's icon column has just been sitting at the enum
     * default ('link') until now, since only 'custom' links ever exposed an
     * icon picker -- backfilling each type's own current icon here means
     * turning on per-button icon choice doesn't visually regress a single
     * existing Hub the moment this ships.
     */
    private const OLD_ICONS = ['link', 'instagram', 'phone', 'email', 'whatsapp'];

    private const NEW_ICONS = [
        'link', 'instagram', 'phone', 'email', 'whatsapp',
        'camera', 'calendar', 'shop', 'wrench', 'document', 'gift', 'map-pin', 'chat', 'user', 'star',
    ];

    private const DEFAULT_ICON_BY_TYPE = [
        'address' => 'map-pin',
        'quick_quote' => 'chat',
        'client_area' => 'user',
        'scheduling' => 'calendar',
        'catalog' => 'shop',
        'portfolio' => 'camera',
    ];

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
            $table->enum('icon', self::NEW_ICONS)->nullable()->default('link');
            $table->boolean('enabled')->default(true);
            $table->integer('position')->default(0);
            $table->timestamps();
        });

        DB::table('hub_links_old')->orderBy('id')->get()->each(function ($link) {
            $row = (array) $link;

            if (isset(self::DEFAULT_ICON_BY_TYPE[$row['type']])) {
                $row['icon'] = self::DEFAULT_ICON_BY_TYPE[$row['type']];
            }

            DB::table('hub_links')->insert($row);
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
            $table->enum('type', ['address', 'quick_quote', 'client_area', 'scheduling', 'catalog', 'portfolio', 'custom'])->index();
            $table->string('label')->nullable();
            $table->string('url')->nullable();
            $table->text('description')->nullable();
            $table->enum('icon', self::OLD_ICONS)->nullable()->default('link');
            $table->boolean('enabled')->default(true);
            $table->integer('position')->default(0);
            $table->timestamps();
        });

        DB::table('hub_links_new')->orderBy('id')->get()->each(function ($link) {
            $row = (array) $link;
            $row['icon'] = in_array($row['icon'], self::OLD_ICONS, true) ? $row['icon'] : 'link';
            DB::table('hub_links')->insert($row);
        });

        Schema::dropIfExists('hub_links_new');
    }
};
