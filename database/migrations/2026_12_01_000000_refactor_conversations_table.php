<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use App\Models\Conversation;
use App\Models\Message;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add store_id and active_order_id
        Schema::table('conversations', function (Blueprint $table) {
            $table->foreignId('store_id')->nullable()->after('seller_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignId('active_order_id')->nullable()->after('order_id')->constrained('orders')->nullOnDelete();
        });

        // 2. Backfill store_id using subquery
        DB::statement('
            update conversations
            set store_id = stores.id
            from stores
            where conversations.seller_id = stores.user_id
        ');

        // 3. Deduplication: Merge and re-parent
        // Group by (buyer_id, store_id)
        $duplicates = DB::table('conversations')
            ->select('buyer_id', 'store_id')
            ->groupBy('buyer_id', 'store_id')
            ->havingRaw('count(*) > 1')
            ->get();

        foreach ($duplicates as $duplicate) {
            $convs = DB::table('conversations')
                ->where('buyer_id', $duplicate->buyer_id)
                ->where('store_id', $duplicate->store_id)
                ->orderBy('id', 'asc')
                ->get();

            $canonical = $convs->shift();

            foreach ($convs as $conv) {
                // Re-parent messages
                DB::table('messages')
                    ->where('conversation_id', $conv->id)
                    ->update(['conversation_id' => $canonical->id]);
                
                // Delete duplicate
                DB::table('conversations')->where('id', $conv->id)->delete();
            }
        }

        // 4. Set UNIQUE constraint
        Schema::table('conversations', function (Blueprint $table) {
            $table->unique(['buyer_id', 'store_id']);
        });

        // 5. Cleanup order_id from conversations
        Schema::table('conversations', function (Blueprint $table) {
            $table->dropForeign(['order_id']);
            $table->dropColumn('order_id');
        });

        // 6. Add order_id to messages to keep historical context
        Schema::table('messages', function (Blueprint $table) {
            $table->foreignId('order_id')->nullable()->after('conversation_id')->constrained('orders')->nullOnDelete();
        });
    }

    public function down(): void
    {
        // ... (down logic)
    }
};