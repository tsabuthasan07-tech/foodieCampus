<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'ready_stock_mode')) {
                $table->string('ready_stock_mode', 20)->default('unlimited')->index()->after('is_ready_available');
            }
            if (! Schema::hasColumn('products', 'ready_stock_qty')) {
                $table->unsignedInteger('ready_stock_qty')->nullable()->default(null)->after('ready_stock_mode');
            }
            if (! Schema::hasColumn('products', 'ready_low_stock_message')) {
                $table->string('ready_low_stock_message', 160)->nullable()->after('ready_stock_qty');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $cols = array_filter(
                ['ready_stock_mode', 'ready_stock_qty', 'ready_low_stock_message'],
                fn ($c) => Schema::hasColumn('products', $c)
            );
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }
};
