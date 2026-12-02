<?php

namespace App\Services;

use Cloudinary\Cloudinary;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class CloudinaryService
{
    public static function isConfigured(): bool
    {
        $url = trim((string) config('services.cloudinary.url', ''));

        return $url !== '' && str_starts_with($url, 'cloudinary://');
    }

    /**
     * Resolve URL gambar secara aman tanpa double-prefix /storage/.
     */
    public static function resolveUrl(?string $path): ?string
    {
        $clean = trim((string) $path);
        if ($clean === '') {
            return null;
        }

        if (
            str_starts_with($clean, 'http://')
            || str_starts_with($clean, 'https://')
            || str_starts_with($clean, 'data:')
        ) {
            return $clean;
        }

        return asset('storage/'.ltrim($clean, '/'));
    }

    /**
     * Sisipkan transformasi otomatis f_auto,q_auto (dan lebar responsif w_{width},c_limit jika diminta)
     * tepat setelah /upload/ untuk URL res.cloudinary.com.
     */
    public static function optimizeUrl(string $url, ?int $width = null): string
    {
        if (! str_contains($url, 'res.cloudinary.com') || ! str_contains($url, '/upload/')) {
            return $url;
        }

        $transform = $width && $width > 0
            ? "f_auto,q_auto,w_{$width},c_limit"
            : 'f_auto,q_auto';

        // Jika sudah ada segmen f_auto,q_auto tanpa lebar, upgrade dengan w_{width},c_limit bila width diberikan
        if ($width && $width > 0 && str_contains($url, '/upload/f_auto,q_auto/')) {
            return preg_replace('#/upload/f_auto,q_auto/#', "/upload/{$transform}/", $url, 1) ?? $url;
        }

        // Lewati jika segmen tepat setelah /upload/ sudah berupa transformasi kustom
        if (preg_match('#/upload/(?:[a-z]{1,3}_[^/]+)(?:,[a-z]{1,3}_[^/]+)*/#', $url) === 1) {
            return $url;
        }

        return preg_replace('#/upload/#', "/upload/{$transform}/", $url, 1) ?? $url;
    }

    /**
     * Unggah UploadedFile, path lokal, atau base64 data URI ke Cloudinary.
     * Fallback otomatis ke disk lokal public bila CLOUDINARY_URL belum diisi.
     */
    public function upload(UploadedFile|string $source, string $subfolder, int $maxWidth = 1200): string
    {
        $subfolder = trim($subfolder, '/');

        if (! self::isConfigured()) {
            Log::warning('CLOUDINARY_URL belum dikonfigurasi; fallback menyimpan gambar ke disk lokal public.', [
                'subfolder' => $subfolder,
            ]);

            return $this->storeLocallyFallback($source, $subfolder);
        }

        $baseFolder = trim((string) config('services.cloudinary.folder', 'foodiecampus'), '/');
        $targetFolder = $baseFolder !== '' ? "{$baseFolder}/{$subfolder}" : $subfolder;

        $fileInput = $source instanceof UploadedFile
            ? $source->getRealPath()
            : $source;

        $cloudinary = $this->makeClient();
        $result = $cloudinary->uploadApi()->upload($fileInput, [
            'folder' => $targetFolder,
            'resource_type' => 'image',
            'transformation' => [
                [
                    'width' => $maxWidth,
                    'height' => $maxWidth,
                    'crop' => 'limit',
                ],
            ],
        ]);

        $secureUrl = (string) ($result['secure_url'] ?? $result['url'] ?? '');
        if ($secureUrl === '') {
            throw new \RuntimeException('Cloudinary tidak mengembalikan URL gambar yang valid.');
        }

        return self::optimizeUrl($secureUrl);
    }

    /**
     * Hapus gambar lama dari Cloudinary (atau disk lokal bila path lama) secara aman.
     */
    public function deleteByUrl(?string $url): void
    {
        $clean = trim((string) $url);
        if ($clean === '') {
            return;
        }

        if (str_contains($clean, 'res.cloudinary.com')) {
            if (! self::isConfigured()) {
                return;
            }

            $publicId = $this->extractPublicId($clean);
            if (! $publicId) {
                return;
            }

            try {
                $this->makeClient()->uploadApi()->destroy($publicId, [
                    'resource_type' => 'image',
                    'invalidate' => true,
                ]);
            } catch (Throwable $e) {
                Log::warning('Gagal menghapus gambar lama dari Cloudinary: '.$e->getMessage(), [
                    'url' => $clean,
                    'public_id' => $publicId,
                ]);
            }

            return;
        }

        if (str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://') || str_starts_with($clean, 'data:')) {
            return;
        }

        try {
            $relative = ltrim($clean, '/');
            if (Storage::disk('public')->exists($relative)) {
                Storage::disk('public')->delete($relative);
            }
        } catch (Throwable $e) {
            Log::warning('Gagal menghapus file gambar lokal lama: '.$e->getMessage(), [
                'path' => $clean,
            ]);
        }
    }

    /**
     * Ekstrak public_id dari URL Cloudinary (menghapus /upload/, transformasi opsional, versi v12345/, dan ekstensi).
     */
    public function extractPublicId(string $url): ?string
    {
        $parsedPath = parse_url($url, PHP_URL_PATH);
        if (! is_string($parsedPath) || ! str_contains($parsedPath, '/upload/')) {
            return null;
        }

        $afterUpload = substr($parsedPath, strpos($parsedPath, '/upload/') + strlen('/upload/'));
        $segments = array_values(array_filter(explode('/', $afterUpload), fn ($s) => $s !== ''));

        // Lewati segmen transformasi (misal f_auto,q_auto atau w_800,c_limit) & versi (v123456789)
        while (! empty($segments)) {
            $first = $segments[0];
            if (preg_match('/^v\d+$/', $first) === 1) {
                array_shift($segments);
                break;
            }
            if (str_contains($first, ',') || preg_match('/^[a-z]{1,3}_[^\/]+$/', $first) === 1) {
                array_shift($segments);
                continue;
            }
            break;
        }

        if (empty($segments)) {
            return null;
        }

        $joined = implode('/', $segments);

        // Hapus ekstensi file di akhir (.jpg, .png, .webp, dll.)
        return preg_replace('/\.[a-zA-Z0-9]+$/', '', $joined) ?: null;
    }

    protected function makeClient(): Cloudinary
    {
        return new Cloudinary((string) config('services.cloudinary.url'));
    }

    protected function storeLocallyFallback(UploadedFile|string $source, string $subfolder): string
    {
        $localFolder = match ($subfolder) {
            'products' => 'product-images',
            'stores' => 'store-logos',
            default => $subfolder,
        };

        if ($source instanceof UploadedFile) {
            return $source->store($localFolder, 'public');
        }

        if (str_starts_with($source, 'data:image/')) {
            if (preg_match('/^data:image\/([a-zA-Z0-9+]+);base64,(.+)$/', $source, $m)) {
                $ext = strtolower($m[1]) === 'jpeg' ? 'jpg' : strtolower($m[1]);
                $binary = base64_decode($m[2], true);
                if ($binary !== false) {
                    $filename = $localFolder.'/'.Str::random(32).'.'.$ext;
                    Storage::disk('public')->put($filename, $binary);

                    return $filename;
                }
            }
        }

        return $source;
    }
}
