<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('categories')) {
            return;
        }

        $now = now();

        DB::transaction(function () use ($now) {
            // 1. Ubah nama kategori "Snack" -> "Makanan Ringan" tanpa merusak relasi products.category_id
            $snack = DB::table('categories')
                ->whereRaw('LOWER(name) = ?', ['snack'])
                ->first();

            $makananRingan = DB::table('categories')
                ->whereRaw('LOWER(name) = ?', ['makanan ringan'])
                ->first();

            if ($snack && ! $makananRingan) {
                DB::table('categories')
                    ->where('id', $snack->id)
                    ->update([
                        'name' => 'Makanan Ringan',
                        'description' => $snack->description ?: 'Camilan gurih dan ringan untuk teman belajar.',
                        'updated_at' => $now,
                    ]);
            } elseif ($snack && $makananRingan) {
                // Jika keduanya sudah ada, pindahkan relasi produk dari Snack ke Makanan Ringan lalu nonaktifkan duplikat
                if (Schema::hasTable('products') && Schema::hasColumn('products', 'category_id')) {
                    DB::table('products')
                        ->where('category_id', $snack->id)
                        ->update(['category_id' => $makananRingan->id]);
                }

                DB::table('categories')
                    ->where('id', $snack->id)
                    ->delete();
            }

            // 2. Pastikan kategori baru tersedia & aktif (idempotent)
            $newCategories = [
                [
                    'name' => 'Mie & Berkuah',
                    'description' => 'Mie, bakso, soto, seblak, ramen, dan hidangan berkuah hangat.',
                ],
                [
                    'name' => 'Paket Hemat',
                    'description' => 'Paket bundling makanan & minuman lebih terjangkau untuk mahasiswa.',
                ],
                [
                    'name' => 'Frozen Food',
                    'description' => 'Makanan beku siap goreng atau kukus untuk stok di kos.',
                ],
            ];

            foreach ($newCategories as $cat) {
                $exists = DB::table('categories')
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower($cat['name'])])
                    ->exists();

                if (! $exists) {
                    DB::table('categories')->insert([
                        'name' => $cat['name'],
                        'description' => $cat['description'],
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        // Sengaja tidak menghapus kategori atau mengubah nama balik secara destruktif
        // agar relasi produk yang sudah dibuat tetap aman.
    }
};
