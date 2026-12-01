<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('withdrawals')) {
            Schema::create('withdrawals', function (Blueprint $table) {
                $table->id();
                $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->integer('amount');
                $table->integer('transfer_fee')->default(0);
                $table->integer('net_amount');
                $table->string('bank_name', 60);
                $table->string('account_number', 60);
                $table->string('account_holder', 120);
                $table->string('status', 20)->default('pending')->index(); // pending | completed | rejected
                $table->string('transfer_proof_url', 500)->nullable();
                $table->text('admin_note')->nullable();
                $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('processed_at')->nullable();
                $table->timestamps();

                $table->index(['store_id', 'status'], 'withdrawals_store_status_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('withdrawals');
    }
};
