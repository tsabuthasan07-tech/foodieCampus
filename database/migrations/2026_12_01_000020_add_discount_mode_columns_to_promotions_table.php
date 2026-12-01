<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('promotions', function (Blueprint $table) {
            if (! Schema::hasColumn('promotions', 'discount_type')) {
                $table->string('discount_type', 20)->default('none')->after('price_paid');
            }
            if (! Schema::hasColumn('promotions', 'markup_percentage')) {
                $table->unsignedInteger('markup_percentage')->nullable()->after('promo_price');
            }
            if (! Schema::hasColumn('promotions', 'display_original_price')) {
                $table->unsignedInteger('display_original_price')->nullable()->after('markup_percentage');
            }
        });
    }

    public function down(): void
    {
        Schema::table('promotions', function (Blueprint $table) {
            foreach (['display_original_price', 'markup_percentage', 'discount_type'] as $col) {
                if (Schema::hasColumn('promotions', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
