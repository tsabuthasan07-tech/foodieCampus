<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code', 32)->unique();
            $table->foreignId('buyer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('store_id')->constrained('stores')->restrictOnDelete();
            $table->string('pickup_label');
            $table->string('pickup_time', 100);
            $table->string('payment_method', 20); // cod | qris_escrow
            $table->string('payment_scheme', 20); // cod_pure | cod_dp | full_qris
            $table->integer('subtotal');
            $table->integer('service_fee')->default(2000);
            $table->integer('total_amount');
            $table->integer('dp_amount')->default(0);
            $table->integer('remaining_cash')->default(0);
            $table->string('payment_status', 20)->default('unpaid')->index(); // unpaid | dp_paid | paid_held | released | refunded
            $table->integer('order_status')->default(0)->index(); // 0=menunggu konfirmasi, 1=diproses, 2=siap di titik temu, 3=selesai, -1=dibatalkan
            $table->timestamp('confirm_deadline')->nullable();
            $table->string('handover_photo_url')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('buyer_note')->nullable();
            $table->string('snap_token')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
