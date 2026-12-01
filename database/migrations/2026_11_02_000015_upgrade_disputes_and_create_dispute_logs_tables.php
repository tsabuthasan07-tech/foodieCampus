<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('disputes', function (Blueprint $table) {
            if (! Schema::hasColumn('disputes', 'ticket_code')) {
                $table->string('ticket_code', 40)->nullable()->unique()->after('id');
            }
            if (! Schema::hasColumn('disputes', 'reporter_role')) {
                $table->string('reporter_role', 20)->default('buyer')->after('reporter_id');
            }
            if (! Schema::hasColumn('disputes', 'reported_user_id')) {
                $table->foreignId('reported_user_id')->nullable()->after('reporter_role')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('disputes', 'category')) {
                $table->string('category', 100)->default('Lainnya')->after('reported_user_id');
            }
            if (! Schema::hasColumn('disputes', 'description')) {
                $table->text('description')->nullable()->after('category');
            }
            if (! Schema::hasColumn('disputes', 'resolution_action')) {
                $table->string('resolution_action', 40)->nullable()->after('status');
            }
            if (! Schema::hasColumn('disputes', 'strike_applied')) {
                $table->boolean('strike_applied')->default(false)->after('resolution_action');
            }
            if (! Schema::hasColumn('disputes', 'strike_target_user_id')) {
                $table->foreignId('strike_target_user_id')->nullable()->after('strike_applied')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('disputes', 'admin_notes')) {
                $table->text('admin_notes')->nullable()->after('strike_target_user_id');
            }
            if (! Schema::hasColumn('disputes', 'resolved_by')) {
                $table->foreignId('resolved_by')->nullable()->after('admin_notes')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('disputes', 'resolved_at')) {
                $table->timestamp('resolved_at')->nullable()->after('resolved_by');
            }
        });

        Schema::table('disputes', function (Blueprint $table) {
            $table->string('evidence_photo_url', 500)->nullable()->change();
            $table->index(['order_id', 'status'], 'disputes_order_status_idx');
        });

        if (! Schema::hasTable('dispute_logs')) {
            Schema::create('dispute_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('dispute_id')->constrained('disputes')->cascadeOnDelete();
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('actor_role', 20)->default('system'); // buyer | seller | admin | system
                $table->string('action', 60); // opened | escrow_frozen | resolved | strike_issued
                $table->text('note');
                $table->timestamp('created_at')->useCurrent();

                $table->index(['dispute_id', 'created_at'], 'dispute_logs_dispute_created_idx');
            });
        }

        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'is_disputed')) {
                $table->boolean('is_disputed')->default(false)->index()->after('order_status');
            }
            if (! Schema::hasColumn('orders', 'previous_status')) {
                $table->integer('previous_status')->nullable()->after('is_disputed');
            }
            if (! Schema::hasColumn('orders', 'previous_payment_status')) {
                $table->string('previous_payment_status', 30)->nullable()->after('previous_status');
            }
        });

        // Backfill data lama secara aman agar tetap konsisten
        $existingDisputes = DB::table('disputes')->orderBy('id')->get();
        foreach ($existingDisputes as $row) {
            $updates = [];
            if (empty($row->ticket_code)) {
                $datePart = $row->created_at ? date('Ymd', strtotime((string) $row->created_at)) : date('Ymd');
                $updates['ticket_code'] = sprintf('DSP-%s-%04d', $datePart, (int) $row->id);
            }
            if (empty($row->description) && ! empty($row->reason)) {
                $updates['description'] = $row->reason;
            }
            if (empty($row->admin_notes) && ! empty($row->admin_note)) {
                $updates['admin_notes'] = $row->admin_note;
            }
            if ($row->status === 'refunded_buyer') {
                $updates['status'] = 'resolved_buyer';
                $updates['resolution_action'] = 'refund_to_buyer';
            } elseif ($row->status === 'released_seller') {
                $updates['status'] = 'resolved_seller';
                $updates['resolution_action'] = 'release_to_seller';
            }

            if (empty($row->reported_user_id)) {
                $order = DB::table('orders')->where('id', $row->order_id)->first();
                if ($order) {
                    $storeOwnerId = DB::table('stores')->where('id', $order->store_id)->value('user_id');
                    $isSellerReporter = $storeOwnerId && (int) $row->reporter_id === (int) $storeOwnerId;
                    $updates['reporter_role'] = $isSellerReporter ? 'seller' : 'buyer';
                    $updates['reported_user_id'] = $isSellerReporter ? $order->buyer_id : $storeOwnerId;
                }
            }

            if (! empty($updates)) {
                DB::table('disputes')->where('id', $row->id)->update($updates);
            }

            if ($row->status === 'open') {
                DB::table('orders')->where('id', $row->order_id)->update(['is_disputed' => true]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('dispute_logs');

        Schema::table('orders', function (Blueprint $table) {
            $cols = array_filter(['is_disputed', 'previous_status', 'previous_payment_status'], fn ($c) => Schema::hasColumn('orders', $c));
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('disputes', function (Blueprint $table) {
            $table->dropIndex('disputes_order_status_idx');
            foreach (['reported_user_id', 'strike_target_user_id', 'resolved_by'] as $fk) {
                if (Schema::hasColumn('disputes', $fk)) {
                    $table->dropConstrainedForeignId($fk);
                }
            }
            $cols = array_filter([
                'ticket_code',
                'reporter_role',
                'category',
                'description',
                'resolution_action',
                'strike_applied',
                'admin_notes',
                'resolved_at',
            ], fn ($c) => Schema::hasColumn('disputes', $c));
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
