<?php

namespace App\Support;

use App\Models\Dispute;
use App\Models\Order;
use App\Models\Payout;
use App\Models\PickupPoint;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Services\CloudinaryService;

class ViewPresenter
{
    public static function user(?User $u): ?array
    {
        if (! $u) {
            return null;
        }

        $storeName = $u->role === 'seller'
            ? ($u->relationLoaded('store') ? $u->store?->name : $u->store()->value('name'))
            : null;

        return [
            'id' => $u->id,
            'name' => $u->name,
            'username' => $u->username ?? '—',
            'short' => $u->shortName(),
            'email' => $u->email,
            'campus_email' => $u->campus_email,
            'nim' => $u->nim ?? '—',
            'angkatan' => $u->angkatan ?? '—',
            'prodi' => $u->prodi ?? '—',
            'phone' => $u->phone ?? '—',
            'role' => $u->role,
            'is_verified' => (bool) $u->is_verified,
            'seller_verification_status' => $u->seller_verification_status ?? 'none',
            'seller_rejection_note' => $u->seller_rejection_note,
            'is_approved_seller' => $u->isApprovedSeller(),
            'has_verified_campus_email' => $u->hasVerifiedCampusEmail(),
            'strike_count' => (int) $u->strike_count,
            'cod_allowed' => (bool) $u->cod_allowed,
            'store' => $storeName,
            'sub' => match ($u->role) {
                'seller' => ($storeName ?: 'Toko Mahasiswa').' · Penjual',
                'admin' => 'Administrator platform',
                default => 'Pembeli',
            },
            'initial' => $u->initial(),
        ];
    }

    public static function store(?Store $s): array
    {
        if (! $s) {
            return [
                'id' => 0,
                'name' => 'Toko Kampus',
                'initial' => 'T',
                'logo' => null,
                'logo_url' => null,
                'owner' => 'Penjual',
                'emoji' => '🍳',
                'rating' => null,
                'sold' => 0,
                'since' => date('Y'),
                'desc' => '',
                'operating_hours' => '08.00 – 20.00',
                'active_hours' => [],
                'schedule_note' => null,
                'active_status' => [
                    'has_schedule' => false,
                    'is_active_now' => false,
                    'current_slot' => null,
                    'active_until' => null,
                    'next_slot_label' => null,
                    'today_name' => 'Senin',
                    'today_slots' => [],
                    'schedule' => [],
                    'schedule_note' => null,
                ],
                'campus_area' => 'Area Kampus',
                'bank_name' => '',
                'bank_account' => '',
                'bank_account_number' => '',
                'bank_account_holder' => '',
                'bank_verification_status' => 'unsubmitted',
                'bank_rejection_reason' => null,
                'bank_verified_at' => null,
                'is_open' => true,
            ];
        }

        $emoji = match (true) {
            str_contains(mb_strtolower($s->name), 'kopi') => '☕',
            str_contains(mb_strtolower($s->name), 'snack') => '🍿',
            default => '🍳',
        };

        $rawAcctNum = trim((string) ($s->bank_account_number ?? ''));
        if ($rawAcctNum === '—' || $rawAcctNum === '-') {
            $rawAcctNum = '';
        }

        $bankStatus = in_array($s->bank_verification_status, ['unsubmitted', 'pending', 'verified', 'rejected'], true)
            ? $s->bank_verification_status
            : 'unsubmitted';

        return [
            'id' => $s->id,
            'name' => $s->name,
            'initial' => mb_strtoupper(mb_substr(trim($s->name), 0, 1)) ?: 'T',
            'logo' => $s->logo,
            'logo_url' => \App\Services\CloudinaryService::resolveUrl($s->logo),
            'owner' => $s->user?->shortName() ?? 'Penjual',
            'emoji' => $emoji,
            'rating' => null,
            'sold' => (int) $s->total_sold,
            'since' => $s->created_at?->format('Y') ?? date('Y'),
            'desc' => $s->description ?? '',
            'operating_hours' => $s->operating_hours ?? '08.00 – 20.00',
            'active_hours' => is_array($s->active_hours) ? $s->active_hours : [],
            'schedule_note' => $s->schedule_note,
            'active_status' => $s->active_status,
            'campus_area' => $s->campus_area ?? 'Area Kampus',
            'bank_name' => $s->bank_name ?? '',
            'bank_account' => $rawAcctNum,
            'bank_account_number' => $rawAcctNum,
            'bank_account_holder' => trim((string) ($s->bank_account_holder ?? '')),
            'bank_verification_status' => $bankStatus,
            'bank_rejection_reason' => $s->bank_rejection_reason,
            'bank_verified_at' => $s->bank_verified_at?->format('d M Y, H:i'),
            'is_open' => (bool) $s->is_open,
        ];
    }

    public static function product(Product $p): array
    {
        $optionGroups = [];
        if ($p->relationLoaded('optionGroups')) {
            foreach ($p->optionGroups as $group) {
                $opts = [];
                foreach ($group->options as $opt) {
                    $opts[] = [
                        'id' => $opt->id,
                        'name' => $opt->name,
                        'extra_price' => (int) $opt->extra_price,
                        'sort_order' => (int) $opt->sort_order,
                    ];
                }
                $optionGroups[] = [
                    'id' => $group->id,
                    'name' => $group->name,
                    'is_required' => (bool) $group->is_required,
                    'sort_order' => (int) $group->sort_order,
                    'options' => $opts,
                ];
            }
        }

        $isPreorder = (bool) $p->is_preorder;
        $isReadyAvailable = $p->is_ready_available === null ? true : (bool) $p->is_ready_available;
        $readyStockMode = in_array($p->ready_stock_mode, ['unlimited', 'limited', 'out_of_stock'], true)
            ? $p->ready_stock_mode
            : ($isReadyAvailable ? 'unlimited' : 'out_of_stock');
        if (! $isReadyAvailable && $readyStockMode !== 'out_of_stock') {
            $readyStockMode = 'out_of_stock';
        }
        $readyStockQty = $p->ready_stock_qty !== null ? (int) $p->ready_stock_qty : null;
        $readyLowStockMsg = $p->ready_low_stock_message ? trim((string) $p->ready_low_stock_message) : null;

        $lowStockThreshold = $p->po_low_stock_threshold !== null ? (int) $p->po_low_stock_threshold : 5;
        $lowStockMessage = $p->po_low_stock_message ? trim((string) $p->po_low_stock_message) : null;
        $quota = (int) $p->quota;

        $showLowStockAlert = $isPreorder
            && $quota > 0
            && $lowStockThreshold > 0
            && $quota <= $lowStockThreshold
            && filled($lowStockMessage);

        $isReadyLimited = ! $isPreorder && $readyStockMode === 'limited' && (int) $readyStockQty > 0;
        $isSoldOut = $isPreorder
            ? $quota <= 0
            : ($readyStockMode === 'out_of_stock' || ! $isReadyAvailable || ($readyStockMode === 'limited' && (int) $readyStockQty <= 0));

        $maxOrderQty = $isPreorder
            ? max(0, min(20, $quota))
            : ($readyStockMode === 'limited' ? max(0, min(20, (int) $readyStockQty)) : 20);

        $hasActivePromoPrice = (bool) $p->has_active_promo_price;
        $effectivePrice = (int) $p->effective_price;
        $displayOriginalPrice = (int) $p->display_original_price;
        $discountPercentage = (int) $p->discount_percentage;

        return [
            'id' => $p->id,
            'name' => $p->name,
            'store' => $p->store?->name ?? 'Toko Kampus',
            'storeId' => $p->store_id,
            'price' => (int) $p->price,
            'discount_price' => $p->discount_price !== null ? (int) $p->discount_price : null,
            'original_price' => $displayOriginalPrice,
            'promo_price' => $hasActivePromoPrice ? $effectivePrice : null,
            'effective_price' => $effectivePrice,
            'has_active_promo_price' => $hasActivePromoPrice,
            'discount_percentage' => $discountPercentage,
            'store_is_open' => (bool) ($p->store?->is_open ?? true) && ! (bool) ($p->store?->isOutsideActiveHours() ?? false),
            'cat' => $p->category?->name ?? 'Lainnya',
            'category_id' => $p->category_id,
            'emoji' => $p->emoji ?: '🍽️',
            'grad' => $p->grad ?: 'g1',
            'image' => $p->image_url,
            'image_url' => \App\Services\CloudinaryService::resolveUrl($p->image_url),
            'gallery_images' => $p->gallery_images,
            'gallery_items' => ($p->relationLoaded('images') && $p->images->isNotEmpty())
                ? $p->images->map(fn ($img) => [
                    'id' => $img->id,
                    'path' => $img->image_path,
                    'url' => $img->url,
                    'is_primary' => (bool) $img->is_primary,
                ])->values()->all()
                : (! empty($p->image_url) ? [[
                    'id' => null,
                    'path' => $p->image_url,
                    'url' => \App\Services\CloudinaryService::resolveUrl($p->image_url),
                    'is_primary' => true,
                ]] : []),
            'rating' => null,
            'sold' => (int) ($p->sold_qty_sum ?? $p->sold_count ?? 0),
            'quota' => $quota,
            'totalQuota' => (int) $p->total_quota,
            'deadline' => $p->po_deadline ?: 'Tutup 20.00',
            'pickup' => $p->default_pickup ?: 'Gedung A · Lobby Utama',
            'desc' => $p->description ?? '',
            'moderation_status' => $p->moderation_status,
            'active' => (bool) $p->is_active,
            'is_preorder' => $isPreorder,
            'is_ready_available' => $isReadyAvailable,
            'ready_stock_mode' => $readyStockMode,
            'ready_stock_qty' => $readyStockQty,
            'ready_low_stock_message' => $readyLowStockMsg,
            'is_ready_limited' => $isReadyLimited,
            'max_order_qty' => $maxOrderQty,
            'po_low_stock_threshold' => $lowStockThreshold,
            'po_low_stock_message' => $lowStockMessage,
            'show_low_stock_alert' => $showLowStockAlert,
            'is_sold_out' => $isSoldOut,
            'option_groups' => $optionGroups,
            'option_groups_count' => $p->relationLoaded('optionGroups')
                ? $p->optionGroups->count()
                : (int) ($p->option_groups_count ?? 0),
            'time' => $p->created_at?->diffForHumans() ?? 'Baru saja',
        ];
    }

    public static function pickup(PickupPoint $pk): array
    {
        return [
            'id' => $pk->id,
            'label' => $pk->label,
            'time' => $pk->time_slot,
            'note' => $pk->landmark_note ?? '',
            'active' => (bool) $pk->is_active,
        ];
    }

    public static function order(Order $o): array
    {
        $items = [];
        foreach ($o->items as $it) {
            if ($it->product) {
                $p = self::product($it->product);
                $p['price'] = (int) $it->unit_price;
                $items[] = [
                    'p' => $p,
                    'qty' => (int) $it->qty,
                    'unit_price' => (int) $it->unit_price,
                    'extra_price' => (int) $it->extra_price,
                    'selected_options' => is_array($it->selected_options) ? $it->selected_options : [],
                    'subtotal' => (int) $it->subtotal,
                ];
            }
        }

        $messages = [];
        // Cari conversation tergabung hanya jika relasi sudah dimuat (hindari lazy-load / query order_id yang tidak perlu)
        if ($o->relationLoaded('conversation') && $o->conversation && $o->conversation->relationLoaded('messages') && $o->conversation->messages->isNotEmpty()) {
            foreach ($o->conversation->messages as $msg) {
                $messages[] = [
                    'id' => $msg->id,
                    'sender_id' => $msg->sender_id,
                    'sender_name' => $msg->sender?->name ?? 'Pengguna',
                    'sender_role' => $msg->sender?->role ?? 'buyer',
                    'message' => $msg->body,
                    'time' => $msg->created_at?->timezone('Asia/Jakarta')->format('d M, H:i') ?? 'Baru saja',
                ];
            }
        } elseif ($o->relationLoaded('messages')) {
            foreach ($o->messages as $msg) {
                $messages[] = [
                    'id' => $msg->id,
                    'sender_id' => $msg->sender_id,
                    'sender_name' => $msg->sender?->name ?? 'Pengguna',
                    'sender_role' => $msg->sender?->role ?? 'buyer',
                    'message' => $msg->message,
                    'time' => $msg->created_at?->timezone('Asia/Jakarta')->format('d M, H:i') ?? 'Baru saja',
                ];
            }
        }

        $methodLabel = match ($o->payment_scheme) {
            'cod_dp' => 'COD + DP 20%',
            'cod_pure' => 'Cash',
            default => 'E-wallet',
        };

        $hasOpenDispute = (bool) $o->is_disputed || ($o->relationLoaded('disputes')
            ? $o->disputes->contains('status', Dispute::STATUS_OPEN)
            : $o->disputes()->where('status', Dispute::STATUS_OPEN)->exists());

        $disputeDeadline = $o->completed_at?->copy()->addHours(24);
        $canDispute = $o->canOpenDispute();

        $disputesList = [];
        if ($o->relationLoaded('disputes')) {
            foreach ($o->disputes as $disp) {
                $disputesList[] = self::dispute($disp);
            }
        }
        $latestDispute = $disputesList[0] ?? null;

        return [
            'db_id' => $o->id,
            'id' => $o->order_code,
            'buyer' => $o->buyer?->shortName() ?? 'Pembeli',
            'buyer_name' => $o->buyer?->name ?? 'Pembeli',
            'buyer_nim' => $o->buyer?->nim ?? '—',
            'store' => $o->store?->name ?? 'Toko Kampus',
            'seller' => $o->store?->user?->shortName() ?? 'Penjual',
            'seller_name' => $o->store?->user?->name ?? 'Penjual',
            'items' => $items,
            'method' => $methodLabel,
            'payment_method' => $o->payment_method,
            'payment_scheme' => $o->payment_scheme,
            'payment_status' => $o->payment_status,
            'is_pure_cod' => $o->isPureCod(),
            'subtotal' => (int) $o->subtotal,
            'service_fee' => (int) $o->service_fee,
            'cod_fee_amount' => (int) ($o->cod_fee_amount ?? 0),
            'cod_fee_deducted_from_balance' => (int) ($o->cod_fee_deducted_from_balance ?? 0),
            'total_amount' => (int) $o->total_amount,
            'dp_amount' => (int) $o->dp_amount,
            'remaining_cash' => (int) $o->remaining_cash,
            'snap_token' => $o->snap_token,
            'pickup' => $o->pickup_label,
            'time' => $o->pickup_time,
            'status' => (int) $o->order_status,
            'is_disputed' => (bool) $o->is_disputed,
            'date' => $o->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') ?? 'Baru saja',
            'completed_at' => $o->completed_at?->timezone('Asia/Jakarta')->format('d M Y, H:i'),
            'handover_photo_url' => CloudinaryService::resolveUrl($o->handover_photo_url),
            'handover_submitted_at' => $o->handover_submitted_at?->timezone('Asia/Jakarta')->format('d M Y, H:i').' WIB',
            'awaiting_handover_confirm' => $o->isAwaitingBuyerHandoverConfirm(),
            'handover_auto_complete_at' => $o->handover_submitted_at?->copy()->addHours(2)->timezone('Asia/Jakarta')->format('d M Y, H:i').' WIB',
            'can_dispute' => $canDispute,
            'can_cancel' => (int) $o->order_status === 0 && ! $o->is_disputed && empty($disputesList),
            'has_open_dispute' => $hasOpenDispute,
            'dispute_deadline_label' => $disputeDeadline?->timezone('Asia/Jakarta')->format('d M Y, H:i').' WIB',
            'latest_dispute' => $latestDispute,
            'disputes' => $disputesList,
            'note' => $o->buyer_note ?? '',
            'messages' => $messages,
        ];
    }

    public static function dispute(Dispute $d): array
    {
        $meta = $d->statusMeta();
        $logs = [];
        if ($d->relationLoaded('logs')) {
            foreach ($d->logs as $log) {
                $logs[] = [
                    'id' => $log->id,
                    'actor_name' => $log->actor?->name ?? ($log->actor_role === 'system' ? 'Sistem Escrow' : 'Admin'),
                    'actor_role' => $log->actor_role,
                    'action' => $log->action,
                    'note' => $log->note,
                    'time' => $log->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i').' WIB',
                ];
            }
        }

        return [
            'id' => $d->id,
            'ticket_code' => $d->ticket_code ?: sprintf('DSP-%04d', $d->id),
            'order' => $d->order?->order_code ?? '—',
            'order_db_id' => $d->order_id,
            'buyer' => $d->order?->buyer?->shortName() ?? 'Pembeli',
            'buyer_name' => $d->order?->buyer?->name ?? 'Pembeli',
            'buyer_strike_count' => (int) ($d->order?->buyer?->strike_count ?? 0),
            'buyer_cod_allowed' => (bool) ($d->order?->buyer?->cod_allowed ?? true),
            'seller' => $d->order?->store?->name ?? 'Toko',
            'seller_name' => $d->order?->store?->user?->name ?? 'Penjual',
            'reporter_name' => $d->reporter?->name ?? 'Pengguna',
            'reporter_role' => $d->reporter_role ?? 'buyer',
            'reporter_role_label' => ($d->reporter_role === 'seller') ? 'Penjual' : 'Pembeli',
            'reported_name' => $d->reportedUser?->name ?? '—',
            'category' => $d->category ?: 'Lainnya',
            'description' => $d->description ?: ($d->reason ?? ''),
            'reason' => $d->description ?: ($d->reason ?? ''),
            'evidence_url' => CloudinaryService::resolveUrl($d->evidence_photo_url),
            'amount' => (int) ($d->order?->total_amount ?? 0),
            'status' => $d->status,
            'status_label' => $meta['label'],
            'status_tone' => $meta['tone'],
            'resolution_action' => $d->resolution_action,
            'strike_applied' => (bool) $d->strike_applied,
            'admin_notes' => $d->admin_notes ?: $d->admin_note,
            'resolver_name' => $d->resolver?->name,
            'created_at' => $d->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i').' WIB',
            'resolved_at' => $d->resolved_at?->timezone('Asia/Jakarta')->format('d M Y, H:i').' WIB',
            'logs' => $logs,
        ];
    }

    public static function payout(Payout $p): array
    {
        $statusLabel = match ($p->status) {
            'ready' => 'Siap dicairkan',
            'released' => 'Sudah dicairkan',
            default => 'Menunggu verifikasi',
        };

        return [
            'id' => $p->id,
            'store' => $p->store?->name ?? 'Toko',
            'owner' => $p->store?->user?->shortName() ?? 'Penjual',
            'amount' => (int) $p->amount,
            'status' => $statusLabel,
            'raw_status' => $p->status,
        ];
    }
}
