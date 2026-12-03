<?php

namespace App\Http\Controllers;

use App\Mail\BankVerificationMail;
use App\Models\Conversation;
use App\Models\Dispute;
use App\Models\DisputeLog;
use App\Models\Order;
use App\Models\User;
use App\Notifications\BankVerificationNotification;
use App\Services\CloudinaryService;
use App\Support\ViewPresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class DisputeController extends Controller
{
    /**
     * Pengajuan laporan sengketa 2 arah (Pembeli atau Penjual) dari halaman Detail Pesanan.
     */
    public function store(Request $request, string $orderIdentifier, CloudinaryService $cloudinary)
    {
        $user = Auth::user();
        abort_unless($user, 403);

        $order = Order::with(['buyer', 'store.user', 'disputes'])
            ->where(function ($q) use ($orderIdentifier) {
                $q->where('order_code', $orderIdentifier);
                if (ctype_digit($orderIdentifier)) {
                    $q->orWhere('id', (int) $orderIdentifier);
                }
            })
            ->firstOrFail();

        $isBuyer = (int) $order->buyer_id === (int) $user->id;
        $isSeller = $order->store && (int) $order->store->user_id === (int) $user->id;

        abort_unless($isBuyer || $isSeller, 403, 'Anda tidak memiliki akses untuk melaporkan pesanan ini.');

        $reporterRole = $isSeller ? 'seller' : 'buyer';
        $allowedCategories = Dispute::categoriesForRole($reporterRole);

        $data = $request->validate([
            'category' => ['required', 'string', Rule::in($allowedCategories)],
            'description' => ['required', 'string', 'min:15', 'max:1000'],
            'evidence_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'category.required' => 'Kategori masalah wajib dipilih.',
            'category.in' => 'Kategori masalah yang dipilih tidak valid.',
            'description.required' => 'Kronologi singkat wajib diisi.',
            'description.min' => 'Kronologi singkat minimal 15 karakter agar Admin dapat meninjau dengan jelas.',
            'description.max' => 'Kronologi singkat maksimal 1000 karakter.',
            'evidence_photo.image' => 'Bukti foto harus berupa file gambar.',
            'evidence_photo.mimes' => 'Format bukti foto harus JPG, PNG, atau WEBP.',
            'evidence_photo.max' => 'Ukuran bukti foto maksimal 2 MB.',
        ]);

        if (! $order->canOpenDispute()) {
            return back()->with('toast', [
                'msg' => 'Pesanan ini tidak dapat dilaporkan (belum dibayar, dibatalkan, sudah memiliki laporan aktif, atau melewati batas 24 jam setelah selesai).',
                'ok' => false,
            ]);
        }

        $evidenceUrl = null;
        if ($request->hasFile('evidence_photo')) {
            $evidenceUrl = $cloudinary->upload($request->file('evidence_photo'), 'disputes', 1600);
        }

        $counterparty = $isSeller ? $order->buyer : $order->store?->user;
        $roleLabel = $isSeller ? 'Penjual' : 'Pembeli';

        $dispute = null;

        DB::transaction(function () use ($order, $user, $reporterRole, $counterparty, $roleLabel, $data, $evidenceUrl, &$dispute) {
            $lockedOrder = Order::where('id', $order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->is_disputed || $lockedOrder->disputes()->where('status', Dispute::STATUS_OPEN)->exists()) {
                abort(409, 'Laporan sengketa untuk pesanan ini sudah aktif.');
            }

            $dispute = Dispute::create([
                'ticket_code' => Dispute::generateTicketCode(),
                'order_id' => $lockedOrder->id,
                'reporter_id' => $user->id,
                'reporter_role' => $reporterRole,
                'reported_user_id' => $counterparty?->id,
                'category' => $data['category'],
                'description' => trim($data['description']),
                'reason' => '['.$data['category'].'] '.trim($data['description']),
                'evidence_photo_url' => $evidenceUrl,
                'status' => Dispute::STATUS_OPEN,
            ]);

            $lockedOrder->previous_status = (int) $lockedOrder->order_status;
            $lockedOrder->previous_payment_status = $lockedOrder->payment_status;
            $lockedOrder->is_disputed = true;

            if ($lockedOrder->payment_status === 'released') {
                $lockedOrder->payment_status = 'paid_held';
            }

            $lockedOrder->save();

            DisputeLog::create([
                'dispute_id' => $dispute->id,
                'actor_id' => $user->id,
                'actor_role' => $reporterRole,
                'action' => 'opened',
                'note' => "Laporan dibuka oleh {$roleLabel} ({$user->name}) — Kategori: {$data['category']}.",
                'created_at' => now(),
            ]);

            DisputeLog::create([
                'dispute_id' => $dispute->id,
                'actor_id' => null,
                'actor_role' => 'system',
                'action' => 'escrow_frozen',
                'note' => 'Dana escrow pesanan dibekukan sementara hingga keputusan mediasi Admin Kampus.',
                'created_at' => now(),
            ]);
        });

        if ($dispute) {
            $this->notifyAdminsOnOpen($dispute, $order, $roleLabel);
            if ($counterparty) {
                $this->notifyCounterpartyOnOpen($dispute, $order, $counterparty, $isSeller ? 'buyer' : 'seller', $roleLabel);
            }
        }

        return back()->with('toast', [
            'msg' => "Laporan {$dispute->ticket_code} berhasil dikirim. Dana pesanan dibekukan sementara untuk peninjauan Admin.",
            'ok' => true,
        ]);
    }

    /**
     * Daftar tiket sengketa & Manajemen Strike / Pembekuan untuk Admin Kampus.
     */
    public function adminIndex(Request $request)
    {
        $tab = $request->query('tab') === 'strikes' ? 'strikes' : 'disputes';
        $filter = in_array($request->query('filter'), ['open', 'resolved', 'all'], true)
            ? (string) $request->query('filter')
            : 'open';
        $strikeFilter = in_array($request->query('strike_filter'), ['all', 'suspended', 'cod_locked', 'buyer', 'seller'], true)
            ? (string) $request->query('strike_filter')
            : 'all';

        $openCount = Dispute::where('status', Dispute::STATUS_OPEN)->count();
        $resolvedCount = Dispute::where('status', '!=', Dispute::STATUS_OPEN)->count();
        $totalStrikes = Dispute::where('strike_applied', true)->count();

        $query = Dispute::with(['order.buyer', 'order.store.user', 'reporter', 'reportedUser', 'resolver'])
            ->latest('created_at');

        if ($filter === 'open') {
            $query->where('status', Dispute::STATUS_OPEN);
        } elseif ($filter === 'resolved') {
            $query->where('status', '!=', Dispute::STATUS_OPEN);
        }

        $disputes = $query->get()->map(fn (Dispute $d) => ViewPresenter::dispute($d))->all();

        // Daftar pengguna & toko terdampak Strike / COD Terkunci / Pembekuan
        $affectedUsers = User::with('store')
            ->where('role', '!=', 'admin')
            ->where(function ($q) {
                $q->where('strike_count', '>', 0)
                    ->orWhere('cod_permanently_locked', true)
                    ->orWhere('cod_allowed', false)
                    ->orWhere('cod_locked_until', '>', now())
                    ->orWhere('is_permanently_suspended', true)
                    ->orWhere('suspended_until', '>', now())
                    ->orWhereHas('store', function ($sq) {
                        $sq->where('strike_count', '>', 0)
                            ->orWhere('is_permanently_suspended', true)
                            ->orWhere('suspended_until', '>', now());
                    });
            })
            ->orderByDesc('strike_count')
            ->orderByDesc('updated_at')
            ->get();

        $strikeRecords = [];
        foreach ($affectedUsers as $u) {
            $store = $u->store;
            $hasBuyerSanction = (int) $u->strike_count > 0 || $u->isCodLocked() || $u->isSuspended();
            $hasSellerSanction = $store && ((int) $store->strike_count > 0 || $store->isSuspended());

            if ($hasSellerSanction) {
                $strikeRecords[] = [
                    'target_type' => 'seller',
                    'user_id' => $u->id,
                    'store_id' => $store->id,
                    'name' => $u->name,
                    'store_name' => $store->name,
                    'role_label' => 'Penjual · '.$store->name,
                    'strike_count' => (int) $store->strike_count,
                    'is_cod_locked' => false,
                    'cod_lock_label' => null,
                    'is_suspended' => $store->isSuspended(),
                    'suspension_label' => $store->suspensionLabel(),
                    'reason' => $store->suspension_reason ?: $u->suspension_reason,
                ];
            }

            if ($hasBuyerSanction && (! $hasSellerSanction || $u->isCodLocked() || $u->isSuspended())) {
                $strikeRecords[] = [
                    'target_type' => 'buyer',
                    'user_id' => $u->id,
                    'store_id' => null,
                    'name' => $u->name,
                    'store_name' => null,
                    'role_label' => 'Pembeli',
                    'strike_count' => (int) $u->strike_count,
                    'is_cod_locked' => $u->isCodLocked(),
                    'cod_lock_label' => $u->codLockLabel(),
                    'is_suspended' => $u->isSuspended(),
                    'suspension_label' => $u->suspensionLabel(),
                    'reason' => $u->suspension_reason,
                ];
            }
        }

        $strikeCounts = [
            'all' => count($strikeRecords),
            'suspended' => count(array_filter($strikeRecords, fn ($r) => $r['is_suspended'])),
            'cod_locked' => count(array_filter($strikeRecords, fn ($r) => $r['is_cod_locked'])),
            'buyer' => count(array_filter($strikeRecords, fn ($r) => $r['target_type'] === 'buyer')),
            'seller' => count(array_filter($strikeRecords, fn ($r) => $r['target_type'] === 'seller')),
        ];

        $filteredStrikes = array_values(array_filter($strikeRecords, function (array $r) use ($strikeFilter) {
            return match ($strikeFilter) {
                'suspended' => $r['is_suspended'],
                'cod_locked' => $r['is_cod_locked'],
                'buyer' => $r['target_type'] === 'buyer',
                'seller' => $r['target_type'] === 'seller',
                default => true,
            };
        }));

        return view('admin.disputes', [
            'tab' => $tab,
            'disputes' => $disputes,
            'filter' => $filter,
            'openCount' => $openCount,
            'resolvedCount' => $resolvedCount,
            'totalStrikes' => $totalStrikes,
            'allCount' => $openCount + $resolvedCount,
            'strikeFilter' => $strikeFilter,
            'strikeCounts' => $strikeCounts,
            'strikeRecords' => $filteredStrikes,
        ]);
    }

    /**
     * Halaman Audit 3-Lapis (Read-Only) + Panel Keputusan Admin untuk 1 tiket sengketa.
     */
    public function adminShow(Dispute $dispute)
    {
        $dispute->load([
            'order.buyer',
            'order.store.user',
            'order.items.product.store',
            'order.items.product.category',
            'order.conversation.messages.sender',
            'order.messages.sender',
            'reporter',
            'reportedUser',
            'resolver',
            'strikeTarget',
            'logs.actor',
        ]);

        $order = $dispute->order;
        $orderData = $order ? ViewPresenter::order($order) : null;
        $disputeData = ViewPresenter::dispute($dispute);

        // Layer 2: Gabungkan milestone otomatis pesanan + dispute_logs kronologis
        $timeline = $this->buildAuditTimeline($dispute, $order);

        // Layer 3: Riwayat obrolan terpadu (conversations/messages + fallback order_messages)
        $chatLog = $this->buildUnifiedChatLog($order);

        return view('admin.dispute-detail', [
            'd' => $disputeData,
            'disputeModel' => $dispute,
            'o' => $orderData,
            'orderModel' => $order,
            'timeline' => $timeline,
            'chatLog' => $chatLog,
        ]);
    }

    /**
     * Penyelesaian sengketa oleh Admin Kampus (PATCH /admin/disputes/{dispute}/resolve).
     */
    public function adminResolve(Request $request, Dispute $dispute)
    {
        $admin = Auth::user();
        abort_unless($admin && $admin->role === 'admin', 403);

        $data = $request->validate([
            'resolution_action' => ['required', Rule::in([
                Dispute::ACTION_RELEASE_SELLER,
                Dispute::ACTION_REFUND_BUYER,
                Dispute::ACTION_DISMISSED,
            ])],
            'admin_notes' => ['required', 'string', 'min:5', 'max:1000'],
            'apply_strike' => ['nullable', 'boolean'],
            'strike_target' => ['nullable', 'in:buyer,seller'],
            'strike_duration' => ['nullable', 'in:auto,7d,permanent'],
        ], [
            'resolution_action.required' => 'Pilih keputusan mediasi terlebih dahulu.',
            'admin_notes.required' => 'Catatan Keputusan Admin wajib diisi.',
            'admin_notes.min' => 'Catatan Keputusan Admin minimal 5 karakter.',
        ]);

        $dispute->load(['order.buyer', 'order.store.user']);

        if ($dispute->status !== Dispute::STATUS_OPEN) {
            return back()->with('toast', [
                'msg' => 'Tiket sengketa ini sudah diselesaikan sebelumnya.',
                'ok' => false,
            ]);
        }

        $order = $dispute->order;
        $applyStrike = $request->boolean('apply_strike');
        $strikeTargetRole = $data['strike_target'] ?? ($dispute->reporter_role === 'buyer' ? 'seller' : 'buyer');
        $strikeDuration = (string) ($data['strike_duration'] ?? 'auto');
        $strikeTargetUser = null;
        if ($applyStrike && $order) {
            $strikeTargetUser = $strikeTargetRole === 'seller' ? $order->store?->user : $order->buyer;
        }

        $action = $data['resolution_action'];
        $notes = trim($data['admin_notes']);
        $strikeSummary = '';
        $strikeService = app(\App\Services\StrikeService::class);

        DB::transaction(function () use ($dispute, $order, $admin, $action, $notes, $applyStrike, $strikeTargetUser, $strikeTargetRole, $strikeDuration, $strikeService, &$strikeSummary) {
            $lockedDispute = Dispute::where('id', $dispute->id)->lockForUpdate()->firstOrFail();
            if ($lockedDispute->status !== Dispute::STATUS_OPEN) {
                return;
            }

            $newStatus = match ($action) {
                Dispute::ACTION_RELEASE_SELLER => Dispute::STATUS_RESOLVED_SELLER,
                Dispute::ACTION_REFUND_BUYER => Dispute::STATUS_RESOLVED_BUYER,
                default => Dispute::STATUS_DISMISSED,
            };

            $lockedDispute->update([
                'status' => $newStatus,
                'resolution_action' => $action,
                'strike_applied' => $applyStrike && $strikeTargetUser !== null,
                'strike_target_user_id' => ($applyStrike && $strikeTargetUser) ? $strikeTargetUser->id : null,
                'admin_notes' => $notes,
                'admin_note' => $notes,
                'resolved_by' => $admin->id,
                'resolved_at' => now(),
            ]);

            if ($order) {
                $lockedOrder = Order::where('id', $order->id)->lockForUpdate()->first();
                if ($lockedOrder) {
                    if ($action === Dispute::ACTION_RELEASE_SELLER) {
                        $wasCompleted = (int) $lockedOrder->order_status >= 3;
                        $lockedOrder->is_disputed = false;
                        $lockedOrder->order_status = 3;
                        $lockedOrder->payment_status = 'released';
                        $lockedOrder->completed_at = $lockedOrder->completed_at ?: now();
                        $lockedOrder->save();

                        if (! $wasCompleted) {
                            $lockedOrder->loadMissing(['store', 'items.product']);
                            $totalQty = (int) $lockedOrder->items->sum('qty');
                            if ($lockedOrder->store && $totalQty > 0) {
                                $lockedOrder->store->increment('total_sold', $totalQty);
                            }
                            foreach ($lockedOrder->items as $item) {
                                if ($item->product) {
                                    $item->product->increment('sold_count', (int) $item->qty);
                                }
                            }
                        }
                    } elseif ($action === Dispute::ACTION_REFUND_BUYER) {
                        $lockedOrder->is_disputed = false;
                        $lockedOrder->order_status = -1;
                        $lockedOrder->payment_status = 'refunded';
                        $lockedOrder->save();
                    } else {
                        // Tolak laporan: kembalikan ke status sebelumnya
                        $restoredStatus = $lockedOrder->previous_status !== null ? (int) $lockedOrder->previous_status : (int) $lockedOrder->order_status;
                        $restoredPayment = $lockedOrder->previous_payment_status ?: $lockedOrder->payment_status;
                        $lockedOrder->is_disputed = false;
                        $lockedOrder->order_status = $restoredStatus;
                        $lockedOrder->payment_status = $restoredPayment;
                        $lockedOrder->save();
                    }
                }
            }

            $decisionLabel = match ($action) {
                Dispute::ACTION_RELEASE_SELLER => 'Dana dicairkan ke Penjual (pesanan diselesaikan).',
                Dispute::ACTION_REFUND_BUYER => 'Dana dikembalikan (refund) ke Pembeli.',
                default => 'Laporan ditolak dan pesanan dilanjutkan ke status sebelumnya.',
            };

            DisputeLog::create([
                'dispute_id' => $lockedDispute->id,
                'actor_id' => $admin->id,
                'actor_role' => 'admin',
                'action' => 'resolved',
                'note' => "Keputusan Admin ({$admin->name}): {$decisionLabel} Catatan: {$notes}",
                'created_at' => now(),
            ]);

            if ($applyStrike && $strikeTargetUser) {
                $targetStore = $strikeTargetRole === 'seller' ? $order?->store : null;
                $issued = $strikeService->issueStrike(
                    $strikeTargetRole,
                    $strikeTargetUser,
                    $targetStore,
                    $lockedDispute,
                    $admin,
                    $notes,
                    $strikeDuration
                );
                $strikeSummary = ' '.$issued['summary'];

                DisputeLog::create([
                    'dispute_id' => $lockedDispute->id,
                    'actor_id' => $admin->id,
                    'actor_role' => 'admin',
                    'action' => 'strike_issued',
                    'note' => $issued['summary'],
                    'created_at' => now(),
                ]);
            }
        });

        $dispute->refresh()->load(['order.buyer', 'order.store.user']);
        $this->notifyPartiesOnResolved($dispute, $notes, $strikeSummary);

        $toastMsg = match ($action) {
            Dispute::ACTION_RELEASE_SELLER => "Tiket {$dispute->ticket_code} selesai: dana dicairkan ke penjual.{$strikeSummary}",
            Dispute::ACTION_REFUND_BUYER => "Tiket {$dispute->ticket_code} selesai: dana dikembalikan ke pembeli.{$strikeSummary}",
            default => "Tiket {$dispute->ticket_code} ditolak: pesanan dilanjutkan seperti semula.{$strikeSummary}",
        };

        return redirect()->route('admin.disputes.show', $dispute)->with('toast', [
            'msg' => $toastMsg,
            'ok' => true,
        ]);
    }

    public function unlockCod(Request $request, User $user, \App\Services\StrikeService $strikeService)
    {
        $admin = Auth::user();
        abort_unless($admin && $admin->role === 'admin', 403);

        $reason = trim((string) $request->input('reason', 'Akses COD dibuka kembali oleh Admin Kampus.'));
        $strikeService->unlockBuyerCod($user, $admin, $reason);

        return back()->with('toast', [
            'msg' => "Fitur COD untuk {$user->name} berhasil dibuka kembali.",
            'ok' => true,
        ]);
    }

    public function unsuspend(Request $request, User $user, \App\Services\StrikeService $strikeService)
    {
        $admin = Auth::user();
        abort_unless($admin && $admin->role === 'admin', 403);

        $targetType = $request->input('target_type') === 'seller' ? 'seller' : 'buyer';
        $reason = trim((string) $request->input('reason', 'Pembekuan diangkat oleh Admin Kampus.'));
        $store = $targetType === 'seller' ? $user->store : null;

        $strikeService->unsuspendTarget($targetType, $user, $store, $admin, $reason);

        return back()->with('toast', [
            'msg' => ($targetType === 'seller' ? 'Toko '.($store?->name ?? $user->name) : 'Akun '.$user->name).' berhasil diaktifkan kembali.',
            'ok' => true,
        ]);
    }

    public function resetStrike(Request $request, User $user, \App\Services\StrikeService $strikeService)
    {
        $admin = Auth::user();
        abort_unless($admin && $admin->role === 'admin', 403);

        $data = $request->validate([
            'target_type' => ['required', 'in:buyer,seller'],
            'new_level' => ['required', 'integer', 'min:0', 'max:2'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'reason.required' => 'Catatan Admin wajib diisi untuk mengubah atau mereset strike.',
            'reason.min' => 'Catatan Admin minimal 5 karakter.',
        ]);

        $store = $data['target_type'] === 'seller' ? $user->store : null;
        $strikeService->resetOrReduceStrike(
            $data['target_type'],
            $user,
            $store,
            $admin,
            (int) $data['new_level'],
            trim($data['reason'])
        );

        return back()->with('toast', [
            'msg' => "Strike untuk {$user->name} berhasil disesuaikan menjadi {$data['new_level']}/3.",
            'ok' => true,
        ]);
    }

    protected function buildAuditTimeline(Dispute $dispute, ?Order $order): array
    {
        $events = [];

        if ($order) {
            $events[] = [
                'sort' => $order->created_at?->timestamp ?? 0,
                'time' => $order->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i').' WIB',
                'title' => 'Pesanan Dibuat',
                'detail' => "Kode {$order->order_code} · Total ".rp($order->total_amount)." · Metode {$order->payment_scheme}.",
                'badge' => 'Sistem',
                'tone' => 'gray',
                'photo_url' => null,
            ];

            if (in_array($order->payment_status, ['dp_paid', 'paid_held', 'released', 'refunded'], true)) {
                $payLabel = $order->payment_status === 'dp_paid'
                    ? 'DP 20% ('.rp($order->dp_amount).') Lunas via Midtrans'
                    : 'Pembayaran Midtrans / Escrow Lunas ('.rp($order->total_amount).')';
                $events[] = [
                    'sort' => ($order->created_at?->timestamp ?? 0) + 1,
                    'time' => $order->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i').' WIB',
                    'title' => 'Pembayaran Terkonfirmasi',
                    'detail' => $payLabel,
                    'badge' => 'Pembayaran',
                    'tone' => 'blue',
                    'photo_url' => null,
                ];
            }

            if ((int) $order->order_status >= 1 || ((int) ($order->previous_status ?? 0) >= 1)) {
                $events[] = [
                    'sort' => ($order->created_at?->timestamp ?? 0) + 2,
                    'time' => $order->updated_at?->timezone('Asia/Jakarta')->format('d M Y, H:i').' WIB',
                    'title' => 'Diproses oleh Penjual',
                    'detail' => 'Penjual ('.($order->store?->name ?? 'Toko').') mengonfirmasi dan menyiapkan pesanan.',
                    'badge' => 'Penjual',
                    'tone' => 'gray',
                    'photo_url' => null,
                ];
            }

            $conversation = Conversation::with('messages')
                ->where('buyer_id', $order->buyer_id)
                ->where('store_id', $order->store_id)
                ->first();

            if ($conversation && $conversation->relationLoaded('messages')) {
                $acceptedMeetup = $conversation->messages->first(function ($m) {
                    return $m->type === 'meetup_proposal' && data_get($m->metadata, 'status') === 'accepted';
                });
                if ($acceptedMeetup) {
                    $loc = data_get($acceptedMeetup->metadata, 'location', $order->pickup_label);
                    $timeStr = data_get($acceptedMeetup->metadata, 'meetup_time', $order->pickup_time);
                    $events[] = [
                        'sort' => $acceptedMeetup->updated_at?->timestamp ?? $acceptedMeetup->created_at?->timestamp ?? 0,
                        'time' => ($acceptedMeetup->updated_at ?? $acceptedMeetup->created_at)?->timezone('Asia/Jakarta')->format('d M Y, H:i').' WIB',
                        'title' => 'Titik Temu Disepakati di Obrolan',
                        'detail' => "{$loc} · {$timeStr}",
                        'badge' => 'Titik Temu',
                        'tone' => 'green',
                        'photo_url' => null,
                    ];
                }
            }

            if ($order->completed_at || ! empty($order->handover_photo_url)) {
                $events[] = [
                    'sort' => $order->completed_at?->timestamp ?? ($order->updated_at?->timestamp ?? 0),
                    'time' => ($order->completed_at ?? $order->updated_at)?->timezone('Asia/Jakarta')->format('d M Y, H:i').' WIB',
                    'title' => 'Serah Terima / Pesanan Selesai',
                    'detail' => ! empty($order->handover_photo_url)
                        ? 'Pesanan diselesaikan dengan lampiran foto serah terima.'
                        : 'Pesanan ditandai selesai di titik temu.',
                    'badge' => 'Serah Terima',
                    'tone' => 'green',
                    'photo_url' => CloudinaryService::resolveUrl($order->handover_photo_url),
                ];
            }
        }

        foreach ($dispute->logs as $log) {
            $title = match ($log->action) {
                'opened' => 'Laporan Sengketa Dibuka',
                'escrow_frozen' => 'Dana Escrow Dibekukan',
                'resolved' => 'Keputusan Mediasi Admin',
                'strike_issued' => 'Sanksi Strike Diberikan',
                default => 'Catatan Audit Sengketa',
            };

            $tone = match ($log->action) {
                'opened', 'escrow_frozen' => 'amber',
                'strike_issued' => 'red',
                'resolved' => 'green',
                default => 'gray',
            };

            $events[] = [
                'sort' => $log->created_at?->timestamp ?? 0,
                'time' => $log->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i').' WIB',
                'title' => $title,
                'detail' => $log->note,
                'badge' => ucfirst($log->actor_role),
                'tone' => $tone,
                'photo_url' => null,
            ];
        }

        usort($events, fn ($a, $b) => $a['sort'] <=> $b['sort']);

        return $events;
    }

    protected function buildUnifiedChatLog(?Order $order): array
    {
        if (! $order) {
            return [];
        }

        $sellerUserId = $order->store?->user_id;
        $rows = [];

        // Cari conversation terpadu berdasarkan buyer_id dan store_id (aman jika belum pernah chat)
        $conversation = Conversation::with('messages.sender')
            ->where('buyer_id', $order->buyer_id)
            ->where('store_id', $order->store_id)
            ->first();

        if ($conversation && $conversation->messages->isNotEmpty()) {
            foreach ($conversation->messages as $msg) {
                $isSellerSender = $sellerUserId && (int) $msg->sender_id === (int) $sellerUserId;
                $rows[] = [
                    'id' => $msg->id,
                    'sender_name' => $msg->sender?->name ?? 'Pengguna',
                    'role_label' => $isSellerSender ? 'Penjual' : 'Pembeli',
                    'is_seller' => $isSellerSender,
                    'type' => $msg->type ?? 'text',
                    'body' => $msg->body,
                    'metadata' => is_array($msg->metadata) ? $msg->metadata : [],
                    'time' => $msg->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i').' WIB',
                ];
            }

            return $rows;
        }

        if ($order->relationLoaded('messages') && $order->messages->isNotEmpty()) {
            foreach ($order->messages as $msg) {
                $isSellerSender = $sellerUserId && (int) $msg->sender_id === (int) $sellerUserId;
                $rows[] = [
                    'id' => $msg->id,
                    'sender_name' => $msg->sender?->name ?? 'Pengguna',
                    'role_label' => $isSellerSender ? 'Penjual' : 'Pembeli',
                    'is_seller' => $isSellerSender,
                    'type' => 'text',
                    'body' => $msg->message,
                    'metadata' => [],
                    'time' => $msg->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i').' WIB',
                ];
            }
        }

        return $rows;
    }

    protected function notifyAdminsOnOpen(Dispute $dispute, Order $order, string $roleLabel): void
    {
        $admins = User::where('role', 'admin')->get();
        $url = route('admin.disputes.show', $dispute);
        $title = "Laporan Sengketa Baru ({$dispute->ticket_code})";
        $body = "{$roleLabel} melaporkan kendala pada pesanan {$order->order_code} ({$dispute->category}). Dana escrow dibekukan sementara menunggu tinjauan Admin.";

        foreach ($admins as $admin) {
            try {
                $admin->notify(new BankVerificationNotification($title, $body, 'pending', $url));
            } catch (\Throwable) {
            }

            try {
                if (! empty($admin->email)) {
                    Mail::to($admin->email)->send(new BankVerificationMail(
                        mailSubject: "[FoodieCampus] {$title} — Pesanan {$order->order_code}",
                        heading: $title,
                        messageBody: $body,
                        reason: $dispute->description,
                        ctaLabel: 'Buka Audit 3-Lapis',
                        ctaUrl: $url
                    ));
                }
            } catch (\Throwable) {
            }
        }
    }

    protected function notifyCounterpartyOnOpen(Dispute $dispute, Order $order, User $counterparty, string $targetSide, string $reporterRoleLabel): void
    {
        $url = $targetSide === 'seller'
            ? route('seller.order', $order->order_code)
            : route('buyer.order', $order->order_code);
        $title = "Pesanan {$order->order_code} Dilaporkan ({$dispute->ticket_code})";
        $body = "{$reporterRoleLabel} mengajukan laporan masalah ({$dispute->category}). Dana escrow dibekukan sementara hingga Admin Kampus menyelesaikan mediasi.";

        try {
            $counterparty->notify(new BankVerificationNotification($title, $body, 'pending', $url));
        } catch (\Throwable) {
        }

        try {
            if (! empty($counterparty->email)) {
                Mail::to($counterparty->email)->send(new BankVerificationMail(
                    mailSubject: "[FoodieCampus] {$title}",
                    heading: $title,
                    messageBody: $body,
                    reason: $dispute->description,
                    ctaLabel: 'Lihat Log Laporan',
                    ctaUrl: $url
                ));
            }
        } catch (\Throwable) {
        }
    }

    protected function notifyPartiesOnResolved(Dispute $dispute, string $notes, string $strikeSummary): void
    {
        $order = $dispute->order;
        if (! $order) {
            return;
        }

        $meta = $dispute->statusMeta();
        $title = "Keputusan Sengketa {$dispute->ticket_code}: {$meta['label']}";
        $body = "Admin Kampus telah memutuskan laporan pada pesanan {$order->order_code} dengan hasil: {$meta['label']}.{$strikeSummary}";
        $notifStatus = $dispute->status === Dispute::STATUS_DISMISSED ? 'rejected' : 'approved';

        $recipients = array_filter([
            ['user' => $order->buyer, 'url' => route('buyer.order', $order->order_code)],
            ['user' => $order->store?->user, 'url' => route('seller.order', $order->order_code)],
        ], fn ($r) => $r['user'] instanceof User);

        foreach ($recipients as $recipient) {
            $u = $recipient['user'];
            $url = $recipient['url'];

            try {
                $u->notify(new BankVerificationNotification($title, $body, $notifStatus, $url));
            } catch (\Throwable) {
            }

            try {
                if (! empty($u->email)) {
                    Mail::to($u->email)->send(new BankVerificationMail(
                        mailSubject: "[FoodieCampus] {$title}",
                        heading: $title,
                        messageBody: $body,
                        reason: $notes,
                        ctaLabel: 'Lihat Detail Pesanan',
                        ctaUrl: $url
                    ));
                }
            } catch (\Throwable) {
            }
        }
    }
}
