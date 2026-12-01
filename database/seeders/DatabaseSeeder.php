<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\PickupPoint;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Akun Admin Utama (satu-satunya akun awal)
        User::updateOrCreate(
            ['email' => 'admin@student.ac.id'],
            [
                'name' => 'Admin Kampus',
                'username' => 'admin_kampus',
                'campus_email' => 'admin@student.ac.id',
                'password' => Hash::make('admin12345'),
                'nim' => null,
                'angkatan' => null,
                'prodi' => 'Pengelola Platform',
                'phone' => null,
                'role' => 'admin',
                'is_verified' => true,
                'seller_verification_status' => 'none',
                'strike_count' => 0,
                'cod_allowed' => true,
                'email_verified_at' => now(),
            ]
        );

        // 2. Kategori Menu Kampus
        $categories = [
            ['name' => 'Makanan Berat', 'description' => 'Nasi, rice bowl, lauk pauk, dan menu utama mengenyangkan.'],
            ['name' => 'Mie & Berkuah', 'description' => 'Mie, bakso, soto, seblak, ramen, dan hidangan berkuah hangat.'],
            ['name' => 'Makanan Ringan', 'description' => 'Camilan gurih dan ringan untuk teman belajar.'],
            ['name' => 'Minuman', 'description' => 'Kopi, teh, dan minuman segar buatan mahasiswa.'],
            ['name' => 'Dessert', 'description' => 'Kue, brownies, puding, dan hidangan penutup.'],
            ['name' => 'Paket Hemat', 'description' => 'Paket bundling makanan & minuman lebih terjangkau untuk mahasiswa.'],
            ['name' => 'Frozen Food', 'description' => 'Makanan beku siap goreng atau kukus untuk stok di kos.'],
        ];

        foreach ($categories as $cat) {
            Category::updateOrCreate(
                ['name' => $cat['name']],
                ['description' => $cat['description'], 'is_active' => true]
            );
        }

        // 3. Titik Temu Kampus
        $pickups = [
            [
                'label' => 'Gedung A · Lobby Utama',
                'time_slot' => '12.00 – 13.00',
                'landmark_note' => 'Dekat pintu masuk, ada papan nama FoodieCampus',
            ],
            [
                'label' => 'Kantin Fakultas · Lantai 1',
                'time_slot' => '15.00 – 16.00',
                'landmark_note' => 'Depan tenant minuman, dekat tangga',
            ],
            [
                'label' => 'Perpustakaan · Pintu Barat',
                'time_slot' => '16.00 – 17.00',
                'landmark_note' => 'Area parkir sepeda, samping pos satpam',
            ],
        ];

        foreach ($pickups as $pk) {
            PickupPoint::updateOrCreate(
                ['label' => $pk['label']],
                [
                    'store_id' => null,
                    'time_slot' => $pk['time_slot'],
                    'landmark_note' => $pk['landmark_note'],
                    'is_active' => true,
                ]
            );
        }
    }
}
