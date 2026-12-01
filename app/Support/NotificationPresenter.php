<?php

namespace App\Support;

use Illuminate\Notifications\DatabaseNotification;

class NotificationPresenter
{
    public const CAT_ORDERS = 'orders';
    public const CAT_CHAT = 'chat';
    public const CAT_REPORTS = 'reports';

    public static function inferCategory(array $data): string
    {
        $explicit = strtolower(trim((string) ($data['category'] ?? '')));
        if (in_array($explicit, [self::CAT_ORDERS, self::CAT_CHAT, self::CAT_REPORTS], true)) {
            return $explicit;
        }

        $haystack = mb_strtolower(
            ($data['title'] ?? '').' '.($data['body'] ?? '').' '.($data['action_url'] ?? '')
        );

        if (str_contains($haystack, 'sengketa') || str_contains($haystack, 'laporan') || str_contains($haystack, 'dispute') || str_contains($haystack, 'strike')) {
            return self::CAT_REPORTS;
        }

        if (str_contains($haystack, 'obrolan') || str_contains($haystack, 'titik temu') || str_contains($haystack, '/chat')) {
            return self::CAT_CHAT;
        }

        if (str_contains($haystack, 'pesanan') || str_contains($haystack, 'pembayaran') || str_contains($haystack, 'order') || str_contains($haystack, 'midtrans') || str_contains($haystack, 'escrow')) {
            return self::CAT_ORDERS;
        }

        return self::CAT_ORDERS;
    }

    public static function format(DatabaseNotification $notif): array
    {
        $data = is_array($notif->data) ? $notif->data : [];
        $category = self::inferCategory($data);

        $meta = match ($category) {
            self::CAT_CHAT => [
                'label' => 'Obrolan & Titik Temu',
                'icon' => 'chat',
                'tone' => 'blue',
            ],
            self::CAT_REPORTS => [
                'label' => 'Laporan',
                'icon' => 'alert',
                'tone' => 'red',
            ],
            default => [
                'label' => 'Pesanan',
                'icon' => 'receipt',
                'tone' => 'orange',
            ],
        };

        $createdWib = $notif->created_at?->copy()->timezone('Asia/Jakarta');

        return [
            'id' => $notif->id,
            'title' => (string) ($data['title'] ?? 'Pemberitahuan'),
            'body' => (string) ($data['body'] ?? ''),
            'status' => (string) ($data['status'] ?? 'info'),
            'action_url' => ! empty($data['action_url']) ? (string) $data['action_url'] : null,
            'category' => $category,
            'category_label' => $meta['label'],
            'icon' => $meta['icon'],
            'tone' => $meta['tone'],
            'is_unread' => $notif->read_at === null,
            'read_at' => $notif->read_at,
            'time_relative' => $notif->created_at?->diffForHumans() ?? 'Baru saja',
            'time_wib' => $createdWib ? $createdWib->format('d M Y, H:i').' WIB' : 'Baru saja',
        ];
    }
}
