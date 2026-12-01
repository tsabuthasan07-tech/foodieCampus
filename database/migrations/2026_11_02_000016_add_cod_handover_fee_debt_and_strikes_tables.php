<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'handover_submitted_at')) {
                $table->timestamp('handover_submitted_at')->nullable()->after('handover_photo_url');
            }
            if (! Schema::hasColumn('orders', 'cod_fee_amount')) {
                $table->integer('cod_fee_amount')->default(0)->after('service_fee');
            }
            if (! Schema::hasColumn('orders', 'cod_fee_deducted_from_balance')) {
                $table->integer('cod_fee_deducted_from_balance')->default(0)->after('cod_fee_amount');
            }
            if (! Schema::hasColumn('orders', 'cod_fee_settled')) {
                $table->boolean('cod_fee_settled')->default(false)->after('cod_fee_deducted_from_balance');
            }
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('handover_photo_url', 500)->nullable()->change();
        });

        Schema::table('stores', function (Blueprint $table) {
            if (! Schema::hasColumn('stores', 'cod_enabled')) {
                $table->boolean('cod_enabled')->default(true)->after('is_open');
            }
            if (! Schema::hasColumn('stores', 'cod_fee_debt')) {
                $table->integer('cod_fee_debt')->default(0)->after('cod_enabled');
            }
            if (! Schema::hasColumn('stores', 'strike_count')) {
                $table->unsignedTinyInteger('strike_count')->default(0)->after('cod_fee_debt');
            }
            if (! Schema::hasColumn('stores', 'suspended_until')) {
                $table->timestamp('suspended_until')->nullable()->after('strike_count');
            }
            if (! Schema::hasColumn('stores', 'is_permanently_suspended')) {
                $table->boolean('is_permanently_suspended')->default(false)->after('suspended_until');
            }
            if (! Schema::hasColumn('stores', 'suspension_reason')) {
                $table->text('suspension_reason')->nullable()->after('is_permanently_suspended');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'cod_locked_until')) {
                $table->timestamp('cod_locked_until')->nullable()->after('cod_allowed');
            }
            if (! Schema::hasColumn('users', 'cod_permanently_locked')) {
                $table->boolean('cod_permanently_locked')->default(false)->after('cod_locked_until');
            }
            if (! Schema::hasColumn('users', 'suspended_until')) {
                $table->timestamp('suspended_until')->nullable()->after('cod_permanently_locked');
            }
            if (! Schema::hasColumn('users', 'is_permanently_suspended')) {
                $table->boolean('is_permanently_suspended')->default(false)->after('suspended_until');
            }
            if (! Schema::hasColumn('users', 'suspension_reason')) {
                $table->text('suspension_reason')->nullable()->after('is_permanently_suspended');
            }
        });

        if (! Schema::hasTable('cod_fee_payments')) {
            Schema::create('cod_fee_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
                $table->string('midtrans_order_id', 64)->unique();
                $table->integer('amount');
                $table->string('snap_token')->nullable();
                $table->string('status', 20)->default('pending')->index(); // pending | paid | expired | failed
                $table->timestamp('paid_at')->nullable();
                $table->timestamps();

                $table->index(['store_id', 'status'], 'cod_fee_payments_store_status_idx');
            });
        }

        if (! Schema::hasTable('strike_audit_logs')) {
            Schema::create('strike_audit_logs', function (Blueprint $table) {
                $table->id();
                $table->string('target_type', 20)->index(); // buyer | seller
                $table->foreignId('target_user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('store_id')->nullable()->constrained('stores')->nullOnDelete();
                $table->foreignId('dispute_id')->nullable()->constrained('disputes')->nullOnDelete();
                $table->string('action', 40)->index(); // strike_issued | cod_unlocked | unsuspended | strike_reset
                $table->unsignedTinyInteger('strike_level')->default(0);
                $table->integer('duration_days')->nullable();
                $table->text('reason');
                $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['target_user_id', 'created_at'], 'strike_audit_user_created_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('strike_audit_logs');
        Schema::dropIfExists('cod_fee_payments');

        Schema::table('users', function (Blueprint $table) {
            $cols = array_filter(['cod_locked_until', 'cod_permanently_locked', 'suspended_until', 'is_permanently_suspended', 'suspension_reason'], fn ($c) => Schema::hasColumn('users', $c));
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('stores', function (Blueprint $table) {
            $cols = array_filter(['cod_enabled', 'cod_fee_debt', 'strike_count', 'suspended_until', 'is_permanently_suspended', 'suspension_reason'], fn ($c) => Schema::hasColumn('stores', $c));
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('orders', function (Blueprint $table) {
            $cols = array_filter(['handover_submitted_at', 'cod_fee_amount', 'cod_fee_deducted_from_balance', 'cod_fee_settled'], fn ($c) => Schema::hasColumn('orders', $c));
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
