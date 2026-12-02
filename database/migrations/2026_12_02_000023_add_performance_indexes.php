<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // PostgreSQL-safe idempotent composite indexes for frequent filter, join, and sort queries
        $indexes = [
            ['products', 'idx_products_catalog_filter', '(moderation_status, is_active, category_id, store_id)'],
            ['products', 'idx_products_store_active', '(store_id, is_active)'],
            ['orders', 'idx_orders_buyer_status_created', '(buyer_id, order_status, created_at DESC)'],
            ['orders', 'idx_orders_store_status_created', '(store_id, order_status, created_at DESC)'],
            ['orders', 'idx_orders_payment_status', '(payment_status, order_status)'],
            ['promotions', 'idx_promotions_active_lookup', '(status, promo_date, expires_at)'],
            ['promotions', 'idx_promotions_product_status', '(product_id, status, promo_date)'],
            ['messages', 'idx_messages_unread_conv', '(conversation_id, is_read, sender_id)'],
            ['conversations', 'idx_conversations_buyer_last', '(buyer_id, last_message_at DESC)'],
            ['conversations', 'idx_conversations_seller_last', '(seller_id, last_message_at DESC)'],
            ['cart_items', 'idx_cart_items_user_product', '(user_id, product_id)'],
        ];

        foreach ($indexes as [$table, $name, $cols]) {
            if (Schema::hasTable($table)) {
                DB::statement("CREATE INDEX IF NOT EXISTS {$name} ON {$table} {$cols}");
            }
        }
    }

    public function down(): void
    {
        $names = [
            'idx_products_catalog_filter',
            'idx_products_store_active',
            'idx_orders_buyer_status_created',
            'idx_orders_store_status_created',
            'idx_orders_payment_status',
            'idx_promotions_active_lookup',
            'idx_promotions_product_status',
            'idx_messages_unread_conv',
            'idx_conversations_buyer_last',
            'idx_conversations_seller_last',
            'idx_cart_items_user_product',
        ];

        foreach ($names as $name) {
            DB::statement("DROP INDEX IF EXISTS {$name}");
        }
    }
};
