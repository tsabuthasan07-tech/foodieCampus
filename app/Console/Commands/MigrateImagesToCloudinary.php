<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Store;
use App\Services\CloudinaryService;
use Illuminate\Console\Command;
use Throwable;

class MigrateImagesToCloudinary extends Command
{
    protected $signature = 'images:migrate-cloudinary
        {--dry-run : Tampilkan daftar file yang akan dimigrasi tanpa mengunggah atau mengubah database}
        {--delete-local : Hapus file lokal setelah berhasil diunggah ke Cloudinary}';

    protected $description = 'Migrasi semua gambar lokal yang sudah ada (produk, galeri, logo toko, bukti pesanan) ke Cloudinary';

    protected int $migrated = 0;
    protected int $skipped = 0;
    protected int $missing = 0;
    protected int $failed = 0;

    /** @var array<string, string> Cache path lokal -> URL Cloudinary agar file identik tidak diunggah dua kali */
    protected array $uploadedCache = [];

    public function handle(CloudinaryService $cloudinary): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $deleteLocal = (bool) $this->option('delete-local');

        if (! $dryRun && ! CloudinaryService::isConfigured()) {
            $this->error('CLOUDINARY_URL belum dikonfigurasi di file .env. Setel CLOUDINARY_URL terlebih dahulu atau gunakan --dry-run.');

            return self::FAILURE;
        }

        $this->info($dryRun
            ? '=== DRY-RUN: Memindai gambar lokal untuk migrasi ke Cloudinary ==='
            : '=== Memulai migrasi gambar lokal ke Cloudinary ===');

        // 1. Galeri Produk (product_images) + sinkronisasi otomatis products.image_url untuk foto utama
        $this->line('');
        $this->info('[1/4] Memeriksa tabel product_images...');
        ProductImage::with('product')->orderBy('id')->chunk(100, function ($rows) use ($cloudinary, $dryRun, $deleteLocal) {
            foreach ($rows as $img) {
                $newUrl = $this->processRecord(
                    "product_images#{$img->id}",
                    $img->image_path,
                    'products',
                    1200,
                    $cloudinary,
                    $dryRun,
                    $deleteLocal
                );

                if ($newUrl !== null && ! $dryRun) {
                    $img->update(['image_path' => $newUrl]);
                    if ($img->is_primary && $img->product) {
                        $img->product->update(['image_url' => $newUrl]);
                    }
                }
            }
        });

        // 2. Foto Utama Produk Lama (products.image_url) yang belum bermigrasi
        $this->line('');
        $this->info('[2/4] Memeriksa tabel products (image_url)...');
        Product::with('images')->orderBy('id')->chunk(100, function ($rows) use ($cloudinary, $dryRun, $deleteLocal) {
            foreach ($rows as $product) {
                $rawPath = trim((string) ($product->image_url ?? ''));
                if ($rawPath === '') {
                    continue;
                }

                // Jika foto utama sudah di-upload lewat product_images pada run ini, langsung sinkronkan tanpa upload ganda
                $primaryImg = $product->images->firstWhere('is_primary', true) ?? $product->images->first();
                if ($primaryImg && str_starts_with((string) $primaryImg->image_path, 'https://res.cloudinary.com/')) {
                    if ($rawPath !== $primaryImg->image_path) {
                        if ($dryRun) {
                            $this->line("  [DRY-RUN] products#{$product->id} akan disinkronkan ke primary product_images URL.");
                        } else {
                            $product->update(['image_url' => $primaryImg->image_path]);
                        }
                    }
                    $this->skipped++;
                    continue;
                }

                $newUrl = $this->processRecord(
                    "products#{$product->id}",
                    $rawPath,
                    'products',
                    1200,
                    $cloudinary,
                    $dryRun,
                    $deleteLocal
                );

                if ($newUrl !== null && ! $dryRun) {
                    $product->update(['image_url' => $newUrl]);
                }
            }
        });

        // 3. Logo Toko (stores.logo)
        $this->line('');
        $this->info('[3/4] Memeriksa tabel stores (logo)...');
        Store::orderBy('id')->chunk(100, function ($rows) use ($cloudinary, $dryRun, $deleteLocal) {
            foreach ($rows as $store) {
                $newUrl = $this->processRecord(
                    "stores#{$store->id}",
                    $store->logo,
                    'stores',
                    600,
                    $cloudinary,
                    $dryRun,
                    $deleteLocal
                );

                if ($newUrl !== null && ! $dryRun) {
                    $store->update(['logo' => $newUrl]);
                }
            }
        });

        // 4. Foto Bukti Serah Terima Pesanan (orders.handover_photo_url)
        $this->line('');
        $this->info('[4/4] Memeriksa tabel orders (handover_photo_url)...');
        Order::whereNotNull('handover_photo_url')->orderBy('id')->chunk(100, function ($rows) use ($cloudinary, $dryRun, $deleteLocal) {
            foreach ($rows as $order) {
                $newUrl = $this->processRecord(
                    "orders#{$order->id}",
                    $order->handover_photo_url,
                    'proofs',
                    1200,
                    $cloudinary,
                    $dryRun,
                    $deleteLocal
                );

                if ($newUrl !== null && ! $dryRun) {
                    $order->update(['handover_photo_url' => $newUrl]);
                }
            }
        });

        $this->line('');
        $this->table(
            ['Ringkasan', 'Jumlah'],
            [
                ['Migrated', $this->migrated],
                ['Skipped (already Cloudinary)', $this->skipped],
                ['Missing local file', $this->missing],
                ['Failed', $this->failed],
            ]
        );

        return $this->failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    protected function processRecord(
        string $label,
        ?string $rawPath,
        string $subfolder,
        int $maxWidth,
        CloudinaryService $cloudinary,
        bool $dryRun,
        bool $deleteLocal
    ): ?string {
        $path = trim((string) $rawPath);
        if ($path === '') {
            return null;
        }

        if (str_starts_with($path, 'https://res.cloudinary.com/')) {
            $this->skipped++;

            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            $this->skipped++;

            return null;
        }

        $localFile = $this->locateLocalFile($path);
        if (! $localFile) {
            $this->warn("  [MISSING] {$label}: file lokal tidak ditemukan ({$path})");
            $this->missing++;

            return null;
        }

        if ($dryRun) {
            $this->line("  [DRY-RUN] {$label}: {$localFile} -> folder '{$subfolder}'");
            $this->migrated++;

            return null;
        }

        try {
            $cacheKey = $subfolder.'|'.$localFile;
            if (isset($this->uploadedCache[$cacheKey])) {
                $url = $this->uploadedCache[$cacheKey];
            } else {
                $url = $cloudinary->upload($localFile, $subfolder, $maxWidth);
                $this->uploadedCache[$cacheKey] = $url;
            }

            $this->info("  [OK] {$label} -> {$url}");
            $this->migrated++;

            if ($deleteLocal && is_file($localFile)) {
                @unlink($localFile);
            }

            return $url;
        } catch (Throwable $e) {
            $this->error("  [FAIL] {$label}: {$e->getMessage()}");
            $this->failed++;

            return null;
        }
    }

    protected function locateLocalFile(string $relativePath): ?string
    {
        $clean = ltrim($relativePath, '/\\');
        $withoutStoragePrefix = preg_replace('#^storage/#', '', $clean) ?? $clean;

        $candidates = [
            storage_path('app/public/'.$withoutStoragePrefix),
            public_path('storage/'.$withoutStoragePrefix),
            public_path($clean),
        ];

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }
}
