<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Ubah midtrans_order_id dari unique index menjadi regular index agar 1–2 produk dapat berbagi 1 checkout Midtrans
        Schema::table('promotions', function (Blueprint $table) {
            try {
                $table->dropUnique('promotions_midtrans_order_id_unique');
            } catch (\Throwable) {
                // Abaikan jika index sudah tidak ada
            }
            $table->index('midtrans_order_id', 'promotions_midtrans_order_id_idx');
        });

        // 2. Nonaktifkan 3 paket lama tanpa merusak foreign key data historis
        DB::table('promotion_packages')
            ->whereIn('slug', ['homepage_banner', 'top_search', 'story_highlight'])
            ->update([
                'is_active' => false,
                'updated_at' => now(),
            ]);

        // 3. Upsert 1 paket terpadu: Paket Promosi All-in-One
        $now = now();
        $exists = DB::table('promotion_packages')->where('slug', 'all_in_one')->exists();
        if ($exists) {
            DB::table('promotion_packages')->where('slug', 'all_in_one')->update([
                'name' => 'Paket Promosi All-in-One',
                'description' => 'Satu paket lengkap: produkmu tampil sekaligus di Homepage Banner, Story Highlight, dan urutan teratas pencarian sepanjang hari (hingga 23.59 WIB).',
                'is_active' => true,
                'updated_at' => $now,
            ]);
        } else {
            DB::table('promotion_packages')->insert([
                'slug' => 'all_in_one',
                'name' => 'Paket Promosi All-in-One',
                'description' => 'Satu paket lengkap: produkmu tampil sekaligus di Homepage Banner, Story Highlight, dan urutan teratas pencarian sepanjang hari (hingga 23.59 WIB).',
                'price' => 25000,
                'daily_quota' => 5,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('promotions', function (Blueprint $table) {
            try {
                $table->dropIndex('promotions_midtrans_order_id_idx');
            } catch (\Throwable) {
            }
        });
    }
};
