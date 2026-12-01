<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'username')) {
                $table->string('username', 60)->nullable()->unique()->after('name');
            }
            if (! Schema::hasColumn('users', 'phone')) {
                $table->string('phone', 20)->nullable()->after('prodi');
            }
            if (! Schema::hasColumn('users', 'campus_email')) {
                $table->string('campus_email')->nullable()->unique()->after('email');
            }
            if (! Schema::hasColumn('users', 'angkatan')) {
                $table->string('angkatan', 10)->nullable()->after('nim');
            }
            if (! Schema::hasColumn('users', 'seller_verification_status')) {
                $table->string('seller_verification_status', 20)->default('none')->index()->after('is_verified');
            }
            if (! Schema::hasColumn('users', 'seller_rejection_note')) {
                $table->text('seller_rejection_note')->nullable()->after('seller_verification_status');
            }
            if (! Schema::hasColumn('users', 'otp_code')) {
                $table->string('otp_code', 10)->nullable()->after('cod_allowed');
            }
            if (! Schema::hasColumn('users', 'otp_expires_at')) {
                $table->timestamp('otp_expires_at')->nullable()->after('otp_code');
            }
        });

        Schema::table('stores', function (Blueprint $table) {
            if (! Schema::hasColumn('stores', 'phone')) {
                $table->string('phone', 20)->nullable()->after('name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $cols = array_filter([
                'username',
                'campus_email',
                'angkatan',
                'seller_verification_status',
                'seller_rejection_note',
                'otp_code',
                'otp_expires_at',
            ], fn ($c) => Schema::hasColumn('users', $c));

            if ($cols) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('stores', function (Blueprint $table) {
            if (Schema::hasColumn('stores', 'phone')) {
                $table->dropColumn('phone');
            }
        });
    }
};
