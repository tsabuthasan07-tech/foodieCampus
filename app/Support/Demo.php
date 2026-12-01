<?php

namespace App\Support;

/**
 * Data dummy FoodieCampus (port dari prototype data/data.js).
 * Hanya dipakai pada Tahap 1; akan digantikan Eloquent + Supabase di Tahap 2.
 */
class Demo
{
    public const FEE = 500;

    public const CATEGORY_FILTERS = ['Semua', 'Makanan Berat', 'Mie & Berkuah', 'Makanan Ringan', 'Minuman', 'Dessert', 'Paket Hemat', 'Frozen Food'];

    /** @return array<string, array<string, mixed>> */
    public static function accounts(): array
    {
        return [
            'buyer' => [
                'id' => 1, 'name' => 'Dinda Ayu', 'short' => 'Dinda', 'email' => 'dinda@student.ac.id',
                'nim' => '2210512099', 'phone' => '081234567890', 'role' => 'buyer', 'store' => null,
                'sub' => 'Pembeli', 'initial' => 'D',
            ],
            'seller' => [
                'id' => 2, 'name' => 'Rara Kirana', 'short' => 'Rara', 'email' => 'rara@student.ac.id',
                'nim' => '2210512011', 'phone' => '081200000002', 'role' => 'seller', 'store' => 'Dapur Rara',
                'sub' => 'Dapur Rara · Penjual', 'initial' => 'R',
            ],
            'admin' => [
                'id' => 3, 'name' => 'Admin Kampus', 'short' => 'Admin', 'email' => 'admin@student.ac.id',
                'nim' => '0000000000', 'phone' => '081200000003', 'role' => 'admin', 'store' => null,
                'sub' => 'Administrator platform', 'initial' => 'A',
            ],
        ];
    }

    public const DEMO_PASSWORD = 'foodie123';

    public static function products(): array
    {
        return [
            ['id' => 'p1', 'name' => 'Nasi Ayam Geprek Sambal Matah', 'store' => 'Dapur Rara', 'storeId' => 's1', 'price' => 18000, 'cat' => 'Makanan Berat', 'emoji' => '🍗', 'grad' => 'g1', 'rating' => 4.9, 'sold' => 124, 'quota' => 8, 'totalQuota' => 20, 'deadline' => 'Tutup 20.00', 'pickup' => 'Gedung A · Lobby Utama', 'desc' => 'Ayam crispy dengan sambal matah segar, nasi hangat, dan lalapan. Porsi mahasiswa, level pedas bisa request.', 'active' => true],
            ['id' => 'p2', 'name' => 'Mie Ayam Bakso Spesial', 'store' => 'Dapur Rara', 'storeId' => 's1', 'price' => 15000, 'cat' => 'Makanan Berat', 'emoji' => '🍜', 'grad' => 'g2', 'rating' => 4.7, 'sold' => 98, 'quota' => 15, 'totalQuota' => 25, 'deadline' => 'Tutup 19.30', 'pickup' => 'Gedung A · Lobby Utama', 'desc' => 'Mie ayam kenyal dengan topping ayam kecap, bakso sapi, pangsit goreng, dan kuah kaldu hangat.', 'active' => true],
            ['id' => 'p3', 'name' => 'Rice Bowl Beef Teriyaki', 'store' => 'Dapur Rara', 'storeId' => 's1', 'price' => 22000, 'cat' => 'Makanan Berat', 'emoji' => '🍱', 'grad' => 'g3', 'rating' => 4.8, 'sold' => 76, 'quota' => 5, 'totalQuota' => 15, 'deadline' => 'Tutup 18.00', 'pickup' => 'Kantin Fakultas · Lantai 1', 'desc' => 'Daging sapi iris dengan saus teriyaki, nasi Jepang, telur setengah matang, dan edamame.', 'active' => true],
            ['id' => 'p4', 'name' => 'Es Kopi Susu Gula Aren', 'store' => 'Kopi Kampus', 'storeId' => 's2', 'price' => 12000, 'cat' => 'Minuman', 'emoji' => '🧋', 'grad' => 'g7', 'rating' => 4.9, 'sold' => 210, 'quota' => 20, 'totalQuota' => 40, 'deadline' => 'Tutup 21.00', 'pickup' => 'Perpustakaan · Pintu Barat', 'desc' => 'Espresso lokal, susu segar, dan gula aren cair. Disajikan dingin dengan es batu kristal.', 'active' => true],
            ['id' => 'p5', 'name' => 'Matcha Latte Creamy', 'store' => 'Kopi Kampus', 'storeId' => 's2', 'price' => 15000, 'cat' => 'Minuman', 'emoji' => '🍵', 'grad' => 'g3', 'rating' => 4.6, 'sold' => 64, 'quota' => 12, 'totalQuota' => 20, 'deadline' => 'Tutup 21.00', 'pickup' => 'Perpustakaan · Pintu Barat', 'desc' => 'Matcha premium dengan susu creamy dan sedikit madu. Bisa panas atau dingin.', 'active' => true],
            ['id' => 'p6', 'name' => 'Pisang Goreng Keju', 'store' => 'Snack Squad', 'storeId' => 's3', 'price' => 10000, 'cat' => 'Snack', 'emoji' => '🍌', 'grad' => 'g2', 'rating' => 4.8, 'sold' => 156, 'quota' => 30, 'totalQuota' => 40, 'deadline' => 'Tutup 17.00', 'pickup' => 'Gedung B · Kantin', 'desc' => 'Pisang goreng renyah dengan topping keju parut dan susu kental manis. Isi 5 potong.', 'active' => true],
            ['id' => 'p7', 'name' => 'Dimsum Mentai (6 pcs)', 'store' => 'Snack Squad', 'storeId' => 's3', 'price' => 20000, 'cat' => 'Snack', 'emoji' => '🥟', 'grad' => 'g6', 'rating' => 4.7, 'sold' => 89, 'quota' => 4, 'totalQuota' => 12, 'deadline' => 'Tutup 16.00', 'pickup' => 'Gedung B · Kantin', 'desc' => 'Dimsum ayam kukus dengan saus mentai creamy dan taburan nori. Disajikan hangat.', 'active' => true],
            ['id' => 'p8', 'name' => 'Brownies Fudgy Box', 'store' => 'Dapur Rara', 'storeId' => 's1', 'price' => 25000, 'cat' => 'Dessert', 'emoji' => '🍫', 'grad' => 'g7', 'rating' => 4.9, 'sold' => 42, 'quota' => 6, 'totalQuota' => 10, 'deadline' => 'Tutup 18.30', 'pickup' => 'Gedung A · Lobby Utama', 'desc' => 'Brownies cokelat pekat dengan tekstur fudgy. Satu box isi 4 potong, cocok untuk dibagi.', 'active' => true],
        ];
    }

    public static function product(?string $id): ?array
    {
        foreach (self::products() as $p) {
            if ($p['id'] === $id) {
                return $p;
            }
        }

        return null;
    }

    public static function stores(): array
    {
        return [
            's1' => ['name' => 'Dapur Rara', 'owner' => 'Rara', 'emoji' => '🍳', 'rating' => 4.9, 'sold' => 860, 'since' => '2024', 'desc' => 'Masakan rumahan porsi mahasiswa. Buka pre-order setiap hari kerja.'],
            's2' => ['name' => 'Kopi Kampus', 'owner' => 'Bima', 'emoji' => '☕', 'rating' => 4.8, 'sold' => 1240, 'since' => '2023', 'desc' => 'Kopi manual brew dan minuman segar untuk menemani kelas.'],
            's3' => ['name' => 'Snack Squad', 'owner' => 'Tia', 'emoji' => '🍿', 'rating' => 4.7, 'sold' => 540, 'since' => '2025', 'desc' => 'Camilan gurih dan manis, dibuat fresh setiap pagi.'],
        ];
    }

    public static function store(?string $id): array
    {
        $stores = self::stores();

        return $stores[$id] ?? $stores['s1'];
    }

    public static function storeKey(?string $id): string
    {
        return isset(self::stores()[$id]) ? $id : 's1';
    }

    public static function pickups(): array
    {
        return [
            ['id' => 'pk1', 'label' => 'Gedung A · Lobby Utama', 'time' => '12.00 – 13.00', 'note' => 'Dekat pintu masuk, ada papan nama FoodieCampus'],
            ['id' => 'pk2', 'label' => 'Kantin Fakultas · Lantai 1', 'time' => '15.00 – 16.00', 'note' => 'Depan tenant minuman, dekat tangga'],
            ['id' => 'pk3', 'label' => 'Perpustakaan · Pintu Barat', 'time' => '16.00 – 17.00', 'note' => 'Area parkir sepeda, samping pos satpam'],
        ];
    }

    public static function pickup(?string $id): array
    {
        foreach (self::pickups() as $pk) {
            if ($pk['id'] === $id) {
                return $pk;
            }
        }

        return self::pickups()[0];
    }

    public static function orderSteps(): array
    {
        return [
            ['title' => 'Menunggu konfirmasi', 'sub' => 'Pesanan diteruskan ke penjual'],
            ['title' => 'Dikonfirmasi', 'sub' => 'Penjual mulai menyiapkan pesanan'],
            ['title' => 'Siap di titik temu', 'sub' => 'Temui penjual sesuai jadwal'],
            ['title' => 'Selesai', 'sub' => 'Transaksi selesai dan dana diteruskan'],
        ];
    }

    /** Pesanan seed + pesanan baru yang dibuat lewat checkout (disimpan di session). */
    public static function orders(): array
    {
        $seed = [
            ['id' => 'FC-2481', 'buyer' => 'Dinda', 'items' => [['id' => 'p1', 'qty' => 1]], 'method' => 'E-wallet', 'pickup' => 'Gedung A · Lobby Utama', 'time' => 'Hari ini · 12.00–13.00', 'status' => 1, 'date' => 'Hari ini, 09.12'],
            ['id' => 'FC-2480', 'buyer' => 'Bagas', 'items' => [['id' => 'p1', 'qty' => 2]], 'method' => 'Cash', 'pickup' => 'Gedung A · Lobby Utama', 'time' => 'Hari ini · 12.00–13.00', 'status' => 0, 'date' => 'Hari ini, 09.40'],
            ['id' => 'FC-2479', 'buyer' => 'Salsa', 'items' => [['id' => 'p2', 'qty' => 1]], 'method' => 'E-wallet', 'pickup' => 'Kantin Fakultas · Lantai 1', 'time' => 'Hari ini · 15.00–16.00', 'status' => 2, 'date' => 'Hari ini, 08.05'],
            ['id' => 'FC-2478', 'buyer' => 'Raka', 'items' => [['id' => 'p1', 'qty' => 3]], 'method' => 'Cash', 'pickup' => 'Gedung A · Lobby Utama', 'time' => 'Kemarin · 12.00–13.00', 'status' => 3, 'date' => 'Kemarin, 11.20'],
            ['id' => 'FC-2475', 'buyer' => 'Dinda', 'items' => [['id' => 'p4', 'qty' => 1]], 'method' => 'E-wallet', 'pickup' => 'Perpustakaan · Pintu Barat', 'time' => 'Kemarin · 16.00–17.00', 'status' => 3, 'date' => 'Kemarin, 10.02'],
        ];

        return array_merge(array_values(session('demo.orders', [])), $seed);
    }

    public static function order(?string $id): array
    {
        foreach (self::orders() as $o) {
            if ($o['id'] === $id) {
                return $o;
            }
        }

        return self::orders()[0];
    }

    /** @return array<int, array{p: array, qty: int}> */
    public static function orderItems(array $o): array
    {
        $out = [];
        foreach ($o['items'] ?? [] as $it) {
            if ($p = self::product($it['id'])) {
                $out[] = ['p' => $p, 'qty' => $it['qty']];
            }
        }

        return $out;
    }

    public static function orderSubtotal(array $o): int
    {
        return array_sum(array_map(fn ($x) => $x['p']['price'] * $x['qty'], self::orderItems($o)));
    }

    public static function orderTotal(array $o): int
    {
        return self::orderSubtotal($o) + self::FEE;
    }

    /** @return array<int, array{p: array, qty: int}> */
    public static function cartItems(): array
    {
        $out = [];
        foreach (session('demo.cart', []) as $id => $qty) {
            if ($p = self::product((string) $id)) {
                $out[] = ['p' => $p, 'qty' => (int) $qty];
            }
        }

        return $out;
    }

    public static function cartSubtotal(): int
    {
        return array_sum(array_map(fn ($x) => $x['p']['price'] * $x['qty'], self::cartItems()));
    }

    public static function cartCount(): int
    {
        return array_sum(array_map(fn ($x) => $x['qty'], self::cartItems()));
    }

    /* ----------------------------- Penjual (toko s1) ----------------------------- */

    public static function sellerOrders(): array
    {
        return array_values(array_filter(self::orders(), fn ($o) => collect(self::orderItems($o))->contains(fn ($x) => $x['p']['storeId'] === 's1')));
    }

    public static function sellerActive(): array
    {
        return array_values(array_filter(self::sellerOrders(), fn ($o) => $o['status'] >= 0 && $o['status'] < 3));
    }

    public static function sellerDone(): array
    {
        return array_values(array_filter(self::sellerOrders(), fn ($o) => $o['status'] >= 3));
    }

    public static function sellerRevenue(): int
    {
        return array_sum(array_map(fn ($o) => self::orderTotal($o), self::sellerDone()));
    }

    /* ----------------------------- Admin ----------------------------- */

    public static function verify(): array
    {
        $base = [
            ['id' => 'v1', 'name' => 'Nadia Putri', 'nim' => '2210512034', 'email' => 'nadia@student.ac.id', 'role' => 'Penjual', 'time' => '10 menit lalu'],
            ['id' => 'v2', 'name' => 'Bagas Pratama', 'nim' => '2310511088', 'email' => 'bagas@student.ac.id', 'role' => 'Pembeli', 'time' => '32 menit lalu'],
            ['id' => 'v3', 'name' => 'Salsa Nabila', 'nim' => '2210512071', 'email' => 'salsa@student.ac.id', 'role' => 'Penjual', 'time' => '1 jam lalu'],
        ];

        return array_merge(array_values(session('demo.registrations', [])), $base);
    }

    public static function promos(): array
    {
        return [
            ['id' => 'pr1', 'store' => 'Dapur Rara', 'product' => 'Nasi Ayam Geprek Sambal Matah', 'pkg' => 'Homepage Banner', 'date' => '12 – 18 Nov 2026', 'price' => 50000],
            ['id' => 'pr2', 'store' => 'Kopi Kampus', 'product' => 'Es Kopi Susu Gula Aren', 'pkg' => 'Top Search', 'date' => '15 – 20 Nov 2026', 'price' => 35000],
        ];
    }

    public static function moderation(): array
    {
        return [
            ['id' => 'm1', 'name' => 'Tahu Crispy Pedas', 'store' => 'Snack Squad', 'price' => 8000, 'emoji' => '🍢', 'grad' => 'g2', 'time' => '20 menit lalu'],
            ['id' => 'm2', 'name' => 'Es Teh Lemon Madu', 'store' => 'Kopi Kampus', 'price' => 7000, 'emoji' => '🍋', 'grad' => 'g5', 'time' => '1 jam lalu'],
        ];
    }

    public static function disputes(): array
    {
        return [
            ['id' => 'd1', 'order' => 'FC-2468', 'buyer' => 'Nabila', 'seller' => 'Dapur Rara', 'reason' => 'Pesanan tidak sesuai deskripsi (porsi lebih kecil)', 'amount' => 20000],
            ['id' => 'd2', 'order' => 'FC-2461', 'buyer' => 'Yoga', 'seller' => 'Kopi Kampus', 'reason' => 'Pembeli tidak hadir di titik temu', 'amount' => 14000],
        ];
    }

    public static function payouts(): array
    {
        return [
            ['id' => 'po1', 'store' => 'Dapur Rara', 'owner' => 'Rara', 'amount' => 1240000, 'status' => 'Siap dicairkan'],
            ['id' => 'po2', 'store' => 'Kopi Kampus', 'owner' => 'Bima', 'amount' => 860000, 'status' => 'Siap dicairkan'],
            ['id' => 'po3', 'store' => 'Snack Squad', 'owner' => 'Tia', 'amount' => 415000, 'status' => 'Menunggu verifikasi'],
        ];
    }

    public static function categories(): array
    {
        return [
            ['name' => 'Makanan Berat', 'count' => 3, 'active' => true],
            ['name' => 'Snack', 'count' => 2, 'active' => true],
            ['name' => 'Minuman', 'count' => 2, 'active' => true],
            ['name' => 'Dessert', 'count' => 1, 'active' => true],
        ];
    }

    public static function users(): array
    {
        return [
            ['name' => 'Dinda Ayu', 'email' => 'dinda@student.ac.id', 'role' => 'Pembeli', 'status' => 'Aktif'],
            ['name' => 'Rara Kirana', 'email' => 'rara@student.ac.id', 'role' => 'Penjual', 'status' => 'Aktif'],
            ['name' => 'Bima Saputra', 'email' => 'bima@student.ac.id', 'role' => 'Penjual', 'status' => 'Aktif'],
            ['name' => 'Yoga Pratama', 'email' => 'yoga@student.ac.id', 'role' => 'Pembeli', 'status' => 'Diblokir'],
            ['name' => 'Tia Lestari', 'email' => 'tia@student.ac.id', 'role' => 'Penjual', 'status' => 'Aktif'],
        ];
    }
}
