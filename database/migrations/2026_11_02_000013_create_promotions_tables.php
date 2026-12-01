<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promotion_packages', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60)->unique();
            $table->string('name', 100);
            $table->string('description', 255)->nullable();
            $table->unsignedInteger('price');
            $table->unsignedInteger('daily_quota');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();
        DB::table('promotion_packages')->insert([
            [
                'slug' => 'homepage_banner',
                'name' => 'Homepage Banner',
                'description' => 'Tampil sebagai sorotan utama di bagian atas halaman Jelajahi Pembeli sepanjang hari (hingga 23.59 WIB).',
                'price' => 25000,
                'daily_quota' => 3,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'slug' => 'top_search',
                'name' => 'Top Search',
                'description' => 'Produk didorong ke urutan paling atas di katalog dan hasil pencarian pembeli dengan label Promosi.',
                'price' => 15000,
                'daily_quota' => 5,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'slug' => 'story_highlight',
                'name' => 'Story Highlight',
                'description' => 'Tampil di strip Story Highlight dengan bingkai oranye menarik di halaman Jelajahi Pembeli.',
                'price' => 10000,
                'daily_quota' => 6,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        Schema::create('promotions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('promotion_package_id')->constrained('promotion_packages')->cascadeOnDelete();
            $table->date('promo_date');
            $table->unsignedInteger('price_paid');
            $table->string('tagline', 80)->nullable();
            $table->string('payment_status', 30)->default('unpaid');
            $table->string('midtrans_order_id', 80)->nullable()->unique();
            $table->string('snap_token')->nullable();
            $table->string('status', 30)->default('pending_payment');
            $table->string('rejection_reason', 255)->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['promo_date', 'status']);
            $table->index(['promotion_package_id', 'promo_date', 'status'], 'promo_pkg_date_status_idx');
            $table->index(['store_id', 'promo_date', 'status'], 'promo_store_date_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotions');
        Schema::dropIfExists('promotion_packages');
    }
};
