<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'is_ready_available')) {
                $table->boolean('is_ready_available')->nullable()->default(true)->after('is_preorder');
            }
            if (! Schema::hasColumn('products', 'po_low_stock_threshold')) {
                $table->unsignedInteger('po_low_stock_threshold')->nullable()->default(5)->after('is_ready_available');
            }
            if (! Schema::hasColumn('products', 'po_low_stock_message')) {
                $table->string('po_low_stock_message', 160)->nullable()->after('po_low_stock_threshold');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $cols = array_filter(
                ['is_ready_available', 'po_low_stock_threshold', 'po_low_stock_message'],
                fn ($c) => Schema::hasColumn('products', $c)
            );
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }
};
