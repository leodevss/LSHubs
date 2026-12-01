<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Optional bounds on top of the weekly working_hours -- lets a
     * professional's recurring days (e.g. "toda terça e quarta") stop
     * showing up after a certain date, instead of recurring forever. Both
     * null (the default) means no limit, same behavior as today.
     */
    public function up(): void
    {
        Schema::table('professionals', function (Blueprint $table) {
            $table->date('available_from')->nullable()->after('working_hours');
            $table->date('available_until')->nullable()->after('available_from');
        });
    }

    public function down(): void
    {
        Schema::table('professionals', function (Blueprint $table) {
            $table->dropColumn(['available_from', 'available_until']);
        });
    }
};
