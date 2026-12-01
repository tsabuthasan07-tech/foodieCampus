<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ChatController extends Controller
{
    /* ----------------------------- Inbox & Detail ----------------------------- */

    public function buyerIndex(Request $request): View
    {
        return $this->renderInbox($request, 'buyer', null);
    }

    public function buyerShow(Request $request, Conversation $conversation): View
    {
        $this->authorizeParticipant($conversation);

        return $this->renderInbox($request, 'buyer', $conversation);
    }

    public function sellerIndex(Request $request): View
    {
        return $this->renderInbox($request, 'seller', null);
    }

    public function sellerShow(Request $request, Conversation $conversation): View
    {
        $this->authorizeParticipant($conversation);

        return $this->renderInbox($request, 'seller', $conversation);
    }

    /* ----------------------------- Entry Points ----------------------------- */

    public function startFromProduct(Product $product): RedirectResponse
    {
        $user = Auth::user();
        $product->loadMissing('store.user');

        $sellerId = (int) ($product->store?->user_id ?? 0);
        if (! $sellerId) {
            return back()->with('toast', ['msg' => 'Penjual untuk produk ini tidak ditemukan.', 'ok' => false]);
        }

        if ($sellerId === (int) $user->id) {
            return back()->with('toast', ['msg' => 'Kamu tidak dapat mengirim chat ke tokomu sendiri.', 'ok' => false]);
        }

        // Cek apakah ada conversation (buyer_id, store_id) yang sudah ada
        $conversation = Conversation::where('buyer_id', $user->id)
            ->where('seller_id', $sellerId)
            ->where('store_id', $product->store_id) // store_id sudah kita add di migrasi
            ->first();

        if (! $conversation) {
            $conversation = Conversation::create([
                'buyer_id' => $user->id,
                'seller_id' => $sellerId,
                'store_id' => $product->store_id,
                'product_id' => $product->id,
                'last_message_at' => now(),
            ]);
        } else {
            // Ubah product_id jika berbeda (single thread per store)
            if ($conversation->product_id !== $product->id) {
                $conversation->update(['product_id' => $product->id]);
            }
        }

        return redirect()->route('buyer.chat.show', $conversation);
    }

    public function openFromOrder(string $orderCode): RedirectResponse
    {
        $user = Auth::user();
        $order = Order::with(['store.user', 'items.product'])
            ->where('order_code', $orderCode)
            ->firstOrFail();

        $sellerId = (int) ($order->store?->user_id ?? 0);
        $buyerId = (int) $order->buyer_id;

        if ((int) $user->id !== $buyerId && (int) $user->id !== $sellerId) {
            abort(403, 'Anda tidak memiliki akses ke obrolan pesanan ini.');
        }

        $firstProductId = $order->items->first()?->product_id;

        // 1. Cek apakah conversation (buyer_id, store_id) yang sudah ada
        $conversation = Conversation::where('buyer_id', $buyerId)
            ->where('seller_id', $sellerId)
            ->where('store_id', $order->store_id)
            ->first();

        if (! $conversation) {
            $conversation = Conversation::create([
                'buyer_id' => $buyerId,
                'seller_id' => $sellerId,
                'store_id' => $order->store_id,
                'product_id' => $firstProductId,
                'active_order_id' => $order->id,
                'last_message_at' => now(),
            ]);
        } else {
            // Update active_order_id
            $conversation->update(['active_order_id' => $order->id]);
        }

        // 2. Cek apakah pesan order_context sudah ada untuk pesanan ini
        $orderContextExists = \App\Models\Message::where('conversation_id', $conversation->id)
            ->where('type', 'order_context')
            ->where('order_id', $order->id)
            ->exists();

        // 3. Buat pesan order_context jika belum ada
        if (! $orderContextExists && $order->items->isNotEmpty()) {
            $firstItem = $order->items->first();
            $productName = $firstItem->product?->name ?? 'Pesanan Baru';
            $totalAmount = $order->total_amount;
            $itemText = implode(', ', $order->items->map(fn($item) => $item->product?->name ?? 'Item')->toArray());

            \App\Models\Message::create([
                'conversation_id' => $conversation->id,
                'order_id' => $order->id,
                'sender_id' => 0,
                'type' => 'order_context',
                'body' => "Pesanan Baru · {$order->order_code} · {$itemText} · " . rp($totalAmount),
                'metadata' => [
                    'order_code' => $order->order_code,
                    'items' => $order->items->map(fn($item) => [
                        'product_id' => $item->product_id,
                        'name' => $item->product?->name,
                        'qty' => $item->qty,
                        'price' => $item->unit_price,
                    ])->toArray(),
                    'total' => $totalAmount,
                    'payment_method' => $order->payment_method,
                ],
                'is_read' => true,
            ]);
        }

        $isSellerSide = (int) $user->id === $sellerId && $user->isApprovedSeller();

        return $isSellerSide
            ? redirect()->route('seller.chat.show', $conversation)
            : redirect()->route('buyer.chat.show', $conversation);
    }

    /* ----------------------------- AJAX Actions ----------------------------- */

    public function sendMessage(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorizeParticipant($conversation);

        $type = $request->input('type', Message::TYPE_TEXT);

        if ($type === Message::TYPE_MEETUP_PROPOSAL) {
            $data = $request->validate([
                'location' => ['required', 'string', 'max:140'],
                'landmark' => ['nullable', 'string', 'max:140'],
                'time' => ['required', 'string', 'max:80'],
            ]);

            $location = trim($data['location']);
            $landmark = trim((string) ($data['landmark'] ?? ''));
            $time = trim($data['time']);

            $body = "Usulan titik temu: {$location}".($landmark !== '' ? " ({$landmark})" : '')." · {$time}";

            $message = Message::create([
                'conversation_id' => $conversation->id,
                'order_id' => $conversation->active_order_id,
                'sender_id' => Auth::id(),
                'type' => Message::TYPE_MEETUP_PROPOSAL,
                'body' => $body,
                'metadata' => [
                    'location' => $location,
                    'landmark' => $landmark,
                    'time' => $time,
                    'status' => 'pending',
                ],
                'is_read' => false,
            ]);
        } else {
            $data = $request->validate([
                'body' => ['required', 'string', 'max:1500'],
            ]);

            $message = Message::create([
                'conversation_id' => $conversation->id,
                'order_id' => $conversation->active_order_id,
                'sender_id' => Auth::id(),
                'type' => Message::TYPE_TEXT,
                'body' => trim($data['body']),
                'metadata' => null,
                'is_read' => false,
            ]);
        }

        $conversation->update(['last_message_at' => now()]);
        $message->load('sender');

        return response()->json([
            'ok' => true,
            'message' => $this->formatMessage($message, (int) Auth::id()),
        ], 201);
    }

    public function poll(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorizeParticipant($conversation);

        $userId = (int) Auth::id();
        $afterId = max(0, (int) $request->query('after_id', 0));

        // Tandai pesan masuk dari lawan bicara sebagai terbaca
        Message::where('conversation_id', $conversation->id)
            ->where('sender_id', '!=', $userId)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        $newMessages = Message::with('sender')
            ->where('conversation_id', $conversation->id)
            ->where('id', '>', $afterId)
            ->orderBy('id')
            ->get()
            ->map(fn (Message $m) => $this->formatMessage($m, $userId))
            ->values()
            ->all();

        // Kirim juga status terbaru semua kartu meetup_proposal agar pengirim ikut ter-update jika lawan bicara menyepakati
        $proposalStatuses = Message::where('conversation_id', $conversation->id)
            ->where('type', Message::TYPE_MEETUP_PROPOSAL)
            ->get(['id', 'metadata'])
            ->mapWithKeys(fn (Message $m) => [$m->id => $m->metadata['status'] ?? 'pending'])
            ->all();

        $conversation->refresh();

        return response()->json([
            'ok' => true,
            'messages' => $newMessages,
            'proposal_statuses' => $proposalStatuses,
            'agreed' => $conversation->agreed_location ? [
                'location' => $conversation->agreed_location,
                'time' => $conversation->agreed_time,
                'agreed_at' => $conversation->agreed_at?->format('d M, H:i'),
            ] : null,
        ]);
    }

    public function acceptMeetup(Message $message): JsonResponse
    {
        $message->loadMissing(['conversation.order', 'sender']);
        $conversation = $message->conversation;

        if (! $conversation) {
            abort(404);
        }

        $this->authorizeParticipant($conversation);

        $userId = (int) Auth::id();
        if ($message->type !== Message::TYPE_MEETUP_PROPOSAL) {
            return response()->json(['ok' => false, 'message' => 'Pesan bukan usulan titik temu.'], 422);
        }

        if ((int) $message->sender_id === $userId) {
            return response()->json(['ok' => false, 'message' => 'Hanya penerima usulan yang dapat menyepakati lokasi ini.'], 403);
        }

        $meta = is_array($message->metadata) ? $message->metadata : [];
        $meta['status'] = 'accepted';
        $message->update(['metadata' => $meta]);

        $locationText = trim((string) ($meta['location'] ?? 'Titik temu disepakati'));
        $landmarkText = trim((string) ($meta['landmark'] ?? ''));
        $fullLocation = $landmarkText !== '' ? "{$locationText} ({$landmarkText})" : $locationText;
        $timeText = trim((string) ($meta['time'] ?? 'Sesuai kesepakatan'));

        $conversation->update([
            'agreed_location' => $fullLocation,
            'agreed_time' => $timeText,
            'agreed_at' => now(),
            'last_message_at' => now(),
        ]);

        if ($conversation->order) {
            $conversation->order->update([
                'pickup_label' => $fullLocation,
                'pickup_time' => $timeText,
            ]);
        }

        try {
            $proposer = $message->sender;
            if ($proposer && (int) $proposer->id !== $userId) {
                $targetUrl = (int) $proposer->id === (int) $conversation->buyer_id
                    ? route('buyer.chat.show', $conversation->id)
                    : route('seller.chat.show', $conversation->id);
                $proposer->notify(new \App\Notifications\BankVerificationNotification(
                    title: 'Titik temu telah disepakati',
                    body: "Lokasi: {$fullLocation} · Jam: {$timeText}.",
                    status: 'approved',
                    actionUrl: $targetUrl,
                    category: 'chat'
                ));
            }
        } catch (\Throwable) {
        }

        return response()->json([
            'ok' => true,
            'message' => $this->formatMessage($message->fresh('sender'), $userId),
            'agreed' => [
                'location' => $fullLocation,
                'time' => $timeText,
                'agreed_at' => $conversation->agreed_at?->format('d M, H:i'),
            ],
        ]);
    }

    /* ----------------------------- Helpers ----------------------------- */

    private function getOrCreateConversation(int $buyerId, int $sellerId, int $storeId): Conversation
    {
        // Gunakan single constraint (buyer_id, store_id) — order_id boleh null untuk multi-order
        $conversation = Conversation::where('buyer_id', $buyerId)
            ->where('seller_id', $sellerId)
            ->where('store_id', $storeId)
            ->first();

        if ($conversation) {
            return $conversation;
        }

        return Conversation::create([
            'buyer_id' => $buyerId,
            'seller_id' => $sellerId,
            'store_id' => $storeId,
            'last_message_at' => now(),
        ]);
    }

    private function authorizeParticipant(Conversation $conversation): void
    {
        if (! $conversation->hasParticipant((int) Auth::id())) {
            abort(403, 'Anda tidak memiliki izin mengakses obrolan ini.');
        }
    }

    private function renderInbox(Request $request, string $mode, ?Conversation $activeConversation): View
    {
        $userId = (int) Auth::id();

        $query = Conversation::with([
            'buyer',
            'seller.store',
            'order',
            'product',
            'latestMessage',
        ])
            ->withCount([
                'messages as unread_count' => function ($q) use ($userId) {
                    $q->where('is_read', false)->where('sender_id', '!=', $userId);
                },
            ])
            ->orderByDesc('last_message_at')
            ->orderByDesc('id');

        if ($mode === 'seller') {
            $query->where('seller_id', $userId);
        } else {
            $query->where('buyer_id', $userId);
        }

        $conversations = $query->get();

        // Jika membuka percakapan langsung yang valid namun tidak masuk filter default, tetap sertakan
        if ($activeConversation && ! $conversations->contains('id', $activeConversation->id)) {
            $activeConversation->load(['buyer', 'seller.store', 'order', 'product', 'latestMessage']);
            $conversations->prepend($activeConversation);
        }

        // Jika di desktop belum memilih percakapan, pilih percakapan teratas secara otomatis
        if (! $activeConversation && $conversations->isNotEmpty() && ! $request->boolean('list')) {
            $activeConversation = $conversations->first();
        }

        $messages = [];
        if ($activeConversation) {
            // Tandai pesan lawan bicara sudah terbaca saat obrolan dibuka
            Message::where('conversation_id', $activeConversation->id)
                ->where('sender_id', '!=', $userId)
                ->where('is_read', false)
                ->update(['is_read' => true]);

            $activeConversation->load(['buyer', 'seller.store', 'order', 'product']);

            $messages = Message::with('sender')
                ->where('conversation_id', $activeConversation->id)
                ->orderBy('id')
                ->get()
                ->map(fn (Message $m) => $this->formatMessage($m, $userId))
                ->all();

            // Pastikan badge unread di daftar kiri untuk percakapan aktif jadi 0
            $conversations = $conversations->map(function (Conversation $c) use ($activeConversation) {
                if ($c->id === $activeConversation->id) {
                    $c->unread_count = 0;
                }

                return $c;
            });
        }

        return view('chat.index', [
            'mode' => $mode,
            'layout' => $mode === 'seller' ? 'layouts.seller' : 'layouts.buyer',
            'conversations' => $conversations,
            'activeConversation' => $activeConversation,
            'messages' => $messages,
            'showMobileChat' => (bool) $request->route('conversation'),
        ]);
    }

    private function formatMessage(Message $message, int $currentUserId): array
    {
        return [
            'id' => $message->id,
            'sender_id' => (int) $message->sender_id,
            'sender_name' => $message->sender?->shortName() ?? 'Pengguna',
            'is_mine' => (int) $message->sender_id === $currentUserId,
            'type' => $message->type ?: Message::TYPE_TEXT,
            'body' => $message->body,
            'metadata' => is_array($message->metadata) ? $message->metadata : null,
            'is_read' => (bool) $message->is_read,
            'time' => $message->created_at?->format('H:i') ?? 'Baru saja',
            'date_label' => $message->created_at?->format('d M Y') ?? '',
        ];
    }
}
