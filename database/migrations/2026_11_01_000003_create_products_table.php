<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->string('name');
            $table->integer('price');
            $table->text('description')->nullable();
            $table->string('image_url')->nullable();
            $table->string('emoji', 16)->default('🍽️');
            $table->string('grad', 16)->default('g1');
            $table->integer('quota')->default(0);
            $table->integer('total_quota')->default(0);
            $table->string('po_deadline', 60)->nullable();
            $table->string('default_pickup', 150)->nullable();
            $table->decimal('rating', 3, 2)->default(5.00);
            $table->integer('sold_count')->default(0);
            $table->string('moderation_status', 20)->default('approved')->index(); // pending | approved | rejected
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
