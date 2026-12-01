<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            if (! Schema::hasColumn('stores', 'bank_name')) {
                $table->string('bank_name', 60)->nullable();
            }
            if (! Schema::hasColumn('stores', 'bank_account_number')) {
                $table->string('bank_account_number', 40)->nullable()->after('bank_name');
            }
            if (! Schema::hasColumn('stores', 'bank_account_holder')) {
                $table->string('bank_account_holder', 120)->nullable()->after('bank_account_number');
            }
            if (! Schema::hasColumn('stores', 'bank_verification_status')) {
                $table->string('bank_verification_status', 30)->default('unsubmitted')->after('bank_account_holder');
            }
            if (! Schema::hasColumn('stores', 'bank_rejection_reason')) {
                $table->string('bank_rejection_reason', 255)->nullable()->after('bank_verification_status');
            }
            if (! Schema::hasColumn('stores', 'bank_verified_at')) {
                $table->timestamp('bank_verified_at')->nullable()->after('bank_rejection_reason');
            }
        });

        // Backfill aman untuk baris toko yang sudah ada
        DB::table('stores')
            ->where(function ($q) {
                $q->whereNull('bank_account_number')
                    ->orWhere('bank_account_number', '')
                    ->orWhere('bank_account_number', '—')
                    ->orWhere('bank_account_number', '-');
            })
            ->update([
                'bank_account_number' => null,
                'bank_verification_status' => 'unsubmitted',
            ]);

        // Pastikan tabel notifications tersedia untuk notifikasi in-app (lonceng header)
        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $cols = array_filter([
                'bank_account_number',
                'bank_account_holder',
                'bank_verification_status',
                'bank_rejection_reason',
                'bank_verified_at',
            ], fn ($c) => Schema::hasColumn('stores', $c));

            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }
};
