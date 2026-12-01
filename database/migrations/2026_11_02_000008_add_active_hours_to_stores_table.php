<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            if (! Schema::hasColumn('stores', 'active_hours')) {
                $table->json('active_hours')->nullable()->after('operating_hours');
            }
            if (! Schema::hasColumn('stores', 'schedule_note')) {
                $table->string('schedule_note', 160)->nullable()->after('active_hours');
            }
        });
    }

    public function down(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            if (Schema::hasColumn('stores', 'schedule_note')) {
                $table->dropColumn('schedule_note');
            }
            if (Schema::hasColumn('stores', 'active_hours')) {
                $table->dropColumn('active_hours');
            }
        });
    }
};
