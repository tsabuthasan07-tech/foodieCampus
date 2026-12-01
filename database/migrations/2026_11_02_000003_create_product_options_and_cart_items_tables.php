<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_option_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('name', 120);
            $table->boolean('is_required')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('product_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_option_group_id')->constrained('product_option_groups')->cascadeOnDelete();
            $table->string('name', 120);
            $table->integer('extra_price')->default(0);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        if (! Schema::hasTable('cart_items')) {
            Schema::create('cart_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->integer('qty')->default(1);
                $table->json('selected_options')->nullable();
                $table->string('options_signature', 64)->default('')->index();
                $table->integer('extra_price')->default(0);
                $table->timestamps();
            });
        } else {
            Schema::table('cart_items', function (Blueprint $table) {
                if (! Schema::hasColumn('cart_items', 'selected_options')) {
                    $table->json('selected_options')->nullable();
                }
                if (! Schema::hasColumn('cart_items', 'options_signature')) {
                    $table->string('options_signature', 64)->default('')->index();
                }
                if (! Schema::hasColumn('cart_items', 'extra_price')) {
                    $table->integer('extra_price')->default(0);
                }
            });
        }

        Schema::table('order_items', function (Blueprint $table) {
            if (! Schema::hasColumn('order_items', 'selected_options')) {
                $table->json('selected_options')->nullable()->after('unit_price');
            }
            if (! Schema::hasColumn('order_items', 'extra_price')) {
                $table->integer('extra_price')->default(0)->after('selected_options');
            }
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $cols = array_filter(['selected_options', 'extra_price'], fn ($c) => Schema::hasColumn('order_items', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });

        Schema::dropIfExists('cart_items');
        Schema::dropIfExists('product_options');
        Schema::dropIfExists('product_option_groups');
    }
};
