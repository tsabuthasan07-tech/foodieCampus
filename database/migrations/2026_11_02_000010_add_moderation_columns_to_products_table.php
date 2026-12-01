<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'moderated_at')) {
                $table->timestamp('moderated_at')->nullable()->after('moderation_status');
            }
            if (! Schema::hasColumn('products', 'moderation_note')) {
                $table->string('moderation_note', 255)->nullable()->after('moderated_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $cols = array_filter(['moderated_at', 'moderation_note'], fn ($c) => Schema::hasColumn('products', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }
};
