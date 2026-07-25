<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Scheduling moves from one shared calendar per tenant to one calendar
     * per professional, and a booking now names which service it's for
     * (its duration drives the slot length instead of a single tenant-wide
     * slot_duration_minutes). Both columns are nullable so the one real
     * appointment/settings row that predates this change survives without
     * a fabricated service -- new bookings always fill them in via the app.
     */
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->foreignId('professional_id')->nullable()->after('tenant_id')->constrained()->nullOnDelete();
            $table->foreignId('service_id')->nullable()->after('professional_id')->constrained()->nullOnDelete();
        });

        $now = now();

        DB::table('scheduling_settings')->orderBy('id')->get()->each(function ($settings) use ($now) {
            $professionalId = DB::table('professionals')->insertGetId([
                'tenant_id' => $settings->tenant_id,
                'name' => 'Profissional padrão',
                'working_hours' => $settings->working_hours,
                'active' => true,
                'position' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('appointments')
                ->where('tenant_id', $settings->tenant_id)
                ->whereNull('professional_id')
                ->update(['professional_id' => $professionalId]);
        });

        Schema::dropIfExists('scheduling_settings');
    }

    public function down(): void
    {
        Schema::create('scheduling_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('slot_duration_minutes')->default(60);
            $table->json('working_hours');
            $table->timestamps();
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('service_id');
            $table->dropConstrainedForeignId('professional_id');
        });
    }
};
