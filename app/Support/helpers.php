<?php

use App\Models\Order;
use App\Support\ViewPresenter;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;

if (! function_exists('rp')) {
    function rp(int|float|null $n): string
    {
        return 'Rp'.number_format((float) ($n ?? 0), 0, ',', '.');
    }
}

if (! function_exists('icon')) {
    /** Ikon SVG inline (port dari ICONS di prototype). */
    function icon(string $name, int $size = 20): HtmlString
    {
        static $icons = [
            'home' => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/>',
            'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
            'bag' => '<path d="M5 9.5A2 2 0 0 1 7 7.5h10a2 2 0 0 1 2 2l.7 8.2a2.5 2.5 0 0 1-2.5 2.8H6.8a2.5 2.5 0 0 1-2.5-2.8L5 9.5Z"/><path d="M8.5 7.5V6a3.5 3.5 0 0 1 7 0v1.5"/>',
            'receipt' => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Z"/><path d="M9 8h6M9 12h6M9 16h4"/>',
            'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-6 8-6s8 2 8 6"/>',
            'grid' => '<rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/>',
            'box' => '<path d="M21 8 12 3 3 8v8l9 5 9-5V8Z"/><path d="m3 8 9 5 9-5M12 13v8"/>',
            'calendar' => '<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M8 3v4M16 3v4M3 10h18"/>',
            'pin' => '<path d="M12 21s7-6.2 7-11a7 7 0 1 0-14 0c0 4.8 7 11 7 11Z"/><circle cx="12" cy="10" r="2.5"/>',
            'wallet' => '<rect x="3" y="6" width="18" height="14" rx="3"/><path d="M3 10h18M16 15h2"/>',
            'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2 21c0-3.8 3.1-6 7-6s7 2.2 7 6"/><path d="M17 5a3.5 3.5 0 0 1 0 7M18 15c2.5.6 4 2.6 4 6"/>',
            'shield' => '<path d="M12 3 4 6v6c0 5 3.4 8 8 9 4.6-1 8-4 8-9V6l-8-3Z"/><path d="m9 12 2 2 4-4"/>',
            'tag' => '<path d="M20 12 12 20 4 12V4h8l8 8Z"/><circle cx="8.5" cy="8.5" r="1.2"/>',
            'alert' => '<path d="M12 3 2 21h20L12 3Z"/><path d="M12 9v5M12 17.5v.5"/>',
            'check' => '<path d="m5 12 5 5L20 7"/>',
            'chevron' => '<path d="m9 6 6 6-6 6"/>',
            'bell' => '<path d="M18 9a6 6 0 1 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9Z"/><path d="M10 21h4"/>',
            'arrowLeft' => '<path d="m15 6-6 6 6 6"/>',
            'plus' => '<path d="M12 5v14M5 12h14"/>',
            'star' => '<path d="m12 3 2.6 5.3 5.9.9-4.3 4.2 1 5.8-5.2-2.8-5.2 2.8 1-5.8L3.5 9.2l5.9-.9L12 3Z"/>',
            'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
            'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/>',
            'trash' => '<path d="M4 7h16M9 7V4h6v3M6 7l1 14h10l1-14"/>',
            'edit' => '<path d="M4 20h4L20 8l-4-4L4 16v4Z"/>',
            'heart' => '<path d="M12 20s-7-4.4-7-9a4 4 0 0 1 7-2.6A4 4 0 0 1 19 11c0 4.6-7 9-7 9Z"/>',
            'chart' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
            'phone' => '<path d="M5 3h4l2 5-3 2a12 12 0 0 0 6 6l2-3 5 2v4a2 2 0 0 1-2 2A17 17 0 0 1 3 5a2 2 0 0 1 2-2Z"/>',
            'copy' => '<rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
            'megaphone' => '<path d="m3 11 14-6v14L3 13v-2Z"/><path d="M7 14v6h4v-4M19 9a3 3 0 0 1 0 6"/>',
            'chat' => '<path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5Z"/>',
            'send' => '<path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/>',
            'eye' => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
            'upload' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>',
        ];

        return new HtmlString(
            '<svg class="ico" width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">'
            .($icons[$name] ?? '').'</svg>'
        );
    }
}

if (! function_exists('status_badge')) {
    function status_badge(int $status): HtmlString
    {
        if ($status < 0) {
            return new HtmlString('<span class="badge badge--cancel"><span class="badge__dot"></span>Dibatalkan</span>');
        }
        $map = [['wait', 'Menunggu konfirmasi'], ['process', 'Diproses'], ['ready', 'Siap di titik temu'], ['done', 'Selesai']];
        [$cls, $label] = $map[$status] ?? $map[0];

        return new HtmlString('<span class="badge badge--'.$cls.'"><span class="badge__dot"></span>'.$label.'</span>');
    }
}

if (! function_exists('pay_badge')) {
    function pay_badge(array $o): HtmlString
    {
        $scheme = $o['payment_scheme'] ?? null;
        $status = $o['payment_status'] ?? null;

        if ($scheme === 'cod_dp') {
            return new HtmlString(
                $status === 'dp_paid'
                    ? '<span class="badge badge--ready">DP 20% dibayar · sisa tunai</span>'
                    : '<span class="badge badge--wait">Menunggu DP 20%</span>'
            );
        }

        if ($scheme === 'cod_pure' || ($o['method'] ?? '') === 'Cash') {
            return new HtmlString('<span class="badge badge--wait">Bayar tunai saat serah terima</span>');
        }

        return new HtmlString(match ($status) {
            'released' => '<span class="badge badge--done">Selesai · dana diteruskan</span>',
            'refunded' => '<span class="badge badge--cancel">Dana dikembalikan</span>',
            'paid_held' => '<span class="badge badge--done">Dibayar · dana ditahan</span>',
            default => '<span class="badge badge--wait">Menunggu pembayaran QRIS</span>',
        });
    }
}

if (! function_exists('order_items')) {
    function order_items(array $o): array
    {
        return $o['items'] ?? [];
    }
}

if (! function_exists('order_subtotal')) {
    function order_subtotal(array $o): int
    {
        if (isset($o['subtotal'])) {
            return (int) $o['subtotal'];
        }

        return array_sum(array_map(fn ($x) => ($x['p']['price'] ?? 0) * ($x['qty'] ?? 0), order_items($o)));
    }
}

if (! function_exists('order_total')) {
    function order_total(array $o): int
    {
        if (isset($o['total_amount'])) {
            return (int) $o['total_amount'];
        }

        return order_subtotal($o) + (int) ($o['service_fee'] ?? Order::SERVICE_FEE);
    }
}

if (! function_exists('demo_user')) {
    /** Pengguna yang sedang login (format array untuk kompatibilitas view) atau null. */
    function demo_user(): ?array
    {
        return ViewPresenter::user(Auth::user());
    }
}

if (! function_exists('chat_unread_count')) {
    function chat_unread_count(?string $asRole = null): int
    {
        $userId = Auth::id();
        if (! $userId) {
            return 0;
        }

        try {
            return \App\Models\Message::where('is_read', false)
                ->where('sender_id', '!=', $userId)
                ->whereHas('conversation', function ($q) use ($userId, $asRole) {
                    if ($asRole === 'seller') {
                        $q->where('seller_id', $userId);
                    } elseif ($asRole === 'buyer') {
                        $q->where('buyer_id', $userId);
                    } else {
                        $q->where(function ($sub) use ($userId) {
                            $sub->where('buyer_id', $userId)->orWhere('seller_id', $userId);
                        });
                    }
                })
                ->count();
        } catch (\Throwable) {
            return 0;
        }
    }
}


if (! function_exists('category_icon')) {
    /**
     * Kembalikan ikon SVG garis minimalis (16px) berdasarkan nama/slug kategori produk.
     */
    function category_icon(string $categoryName): \Illuminate\Support\HtmlString
    {
        $key = mb_strtolower(trim($categoryName));

        $svg = match (true) {
            // Semua -> grid 4 kotak
            $key === 'semua' || $key === 'all' =>
                '<svg class="fc-cat-ico" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>',

            // Dessert -> potongan kue (cake slice); dicek sebelum Minuman agar "dessert" tidak bentrok dengan "es"
            str_contains($key, 'dessert') || str_contains($key, 'kue') || str_contains($key, 'roti') || str_contains($key, 'manis') || str_contains($key, 'cake') || str_contains($key, 'pastry') || str_contains($key, 'donat') || str_contains($key, 'puding') =>
                '<svg class="fc-cat-ico" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="7" r="2"/><path d="M7.2 7.9 3 11v9c0 .6.4 1 1 1h16c.6 0 1-.4 1-1v-9c0-2-3-6-7-8l-3.6 2.6"/><path d="M16 13H3"/><path d="M16 17H3"/></svg>',

            // Mie & Berkuah -> mangkuk hangat (bowl/soup)
            str_contains($key, 'mie') || str_contains($key, 'kuah') || str_contains($key, 'bakso') || str_contains($key, 'soto') || str_contains($key, 'ramen') || str_contains($key, 'seblak') || str_contains($key, 'sup') =>
                '<svg class="fc-cat-ico" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12h16a8 8 0 0 1-16 0Z"/><path d="M7 20h10"/><path d="M9 7V5M12 6V4M15 7V5"/></svg>',

            // Makanan Ringan / Snack -> biskuit (cookie); dicek sebelum Makanan Berat agar "makanan ringan" tidak kena "makan"
            str_contains($key, 'ringan') || str_contains($key, 'snack') || str_contains($key, 'camilan') || str_contains($key, 'goreng') || str_contains($key, 'jajan') || str_contains($key, 'keripik') =>
                '<svg class="fc-cat-ico" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2a10 10 0 1 0 10 10 4 4 0 0 1-5-5 4 4 0 0 1-5-5"/><path d="M8.5 8.5v.01"/><path d="M16 15.5v.01"/><path d="M12 12v.01"/><path d="M11 17v.01"/><path d="M7 14v.01"/></svg>',

            // Paket Hemat -> kotak paket (package)
            str_contains($key, 'paket') || str_contains($key, 'hemat') || str_contains($key, 'bundling') || str_contains($key, 'combo') =>
                '<svg class="fc-cat-ico" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 21.73a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73z"/><path d="M12 22V12"/><polyline points="3.29 7 12 12 20.71 7"/><path d="m7.5 4.27 9 5.15"/></svg>',

            // Frozen Food -> kepingan salju (snowflake)
            str_contains($key, 'frozen') || str_contains($key, 'beku') =>
                '<svg class="fc-cat-ico" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="2" y1="12" x2="22" y2="12"/><line x1="12" y1="2" x2="12" y2="22"/><path d="m20 16-4-4 4-4"/><path d="m4 8 4 4-4 4"/><path d="m16 4-4 4-4-4"/><path d="m8 20 4-4 4 4"/></svg>',

            // Minuman -> cangkir/gelas minuman (cup); pakai batas kata untuk "es"
            str_contains($key, 'minum') || str_contains($key, 'kopi') || str_contains($key, 'teh') || str_contains($key, 'jus') || str_contains($key, 'boba') || str_contains($key, 'susu') || (bool) preg_match('/\bes\b/u', $key) =>
                '<svg class="fc-cat-ico" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 8h1a4 4 0 1 1 0 8h-1"/><path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"/><line x1="6" y1="2" x2="6" y2="4"/><line x1="10" y1="2" x2="10" y2="4"/><line x1="14" y1="2" x2="14" y2="4"/></svg>',

            // Sehat / Salad -> daun (leaf)
            str_contains($key, 'sehat') || str_contains($key, 'salad') || str_contains($key, 'buah') || str_contains($key, 'sayur') =>
                '<svg class="fc-cat-ico" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/></svg>',

            // Makanan Berat -> sendok & garpu (utensils)
            str_contains($key, 'berat') || str_contains($key, 'makan') || str_contains($key, 'nasi') || str_contains($key, 'lauk') || str_contains($key, 'ayam') || str_contains($key, 'bebek') || str_contains($key, 'ikan') || str_contains($key, 'sate') =>
                '<svg class="fc-cat-ico" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2v0a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/></svg>',

            // Fallback kategori lain -> tag
            default =>
                '<svg class="fc-cat-ico" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>',
        };

        return new \Illuminate\Support\HtmlString($svg);
    }
}

if (! function_exists('admin_whatsapp_url')) {
    /**
     * Bangun tautan WhatsApp resmi Admin Kampus FoodieCampus dengan template pesan terisi otomatis.
     */
    function admin_whatsapp_url(?string $orderCode = null): string
    {
        $number = preg_replace('/\D+/', '', (string) config('foodiecampus.contact.whatsapp_number', '6287741938973')) ?: '6287741938973';
        $user = auth()->user();
        $name = $user && trim((string) $user->name) !== '' ? trim((string) $user->name) : '-';
        $email = $user && trim((string) $user->email) !== '' ? trim((string) $user->email) : '-';
        $orderRef = $orderCode && trim($orderCode) !== '' ? trim($orderCode) : '-';

        $text = "Halo Admin FoodieCampus, saya ingin mengajukan bantuan / pelaporan kendala.\n\n"
            ."Nama: {$name}\n"
            ."Email Akun: {$email}\n"
            ."Keperluan: Pelaporan Kendala / Bantuan / Penghapusan Akun\n"
            ."Nomor Pesanan (jika ada): {$orderRef}\n"
            .'Detail Kendala: ';

        return 'https://wa.me/'.$number.'?text='.urlencode($text);
    }
}

if (! function_exists('cloudinary_url')) {
    /**
     * Optimalkan URL gambar Cloudinary secara responsif (f_auto,q_auto,w_{width},c_limit).
     */
    function cloudinary_url(?string $url, int $width = 600): string
    {
        $resolved = \App\Services\CloudinaryService::resolveUrl($url);
        if (! $resolved) {
            return '';
        }

        return \App\Services\CloudinaryService::optimizeUrl($resolved, $width);
    }
}
