<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('enrollment_applications', function (Blueprint $table) {
            $table->string('application_number')->nullable()->unique()->after('branch_id');
            $table->string('payment_token', 80)->nullable()->unique()->after('application_number');
            $table->decimal('enrollment_fee_amount', 12, 2)->default(15000.00)->after('status');
            $table->string('payment_status')->default('unpaid')->after('enrollment_fee_amount'); // unpaid, pending, paid, failed, expired, waived
            $table->timestamp('paid_at')->nullable()->after('payment_status');
            $table->timestamp('expires_at')->nullable()->after('paid_at');

            $table->index(['branch_id', 'payment_status']);
        });

        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->uuid('invoice_id')->nullable()->change();
            $table->uuid('student_id')->nullable()->change();
            $table->foreignUuid('enrollment_application_id')
                ->nullable()
                ->after('branch_id')
                ->constrained('enrollment_applications')
                ->nullOnDelete();

            $table->index(['enrollment_application_id', 'status'], 'payment_txn_enrollment_status_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->dropIndex('payment_txn_enrollment_status_idx');
            $table->dropConstrainedForeignId('enrollment_application_id');
        });

        Schema::table('enrollment_applications', function (Blueprint $table) {
            $table->dropIndex(['branch_id', 'payment_status']);
            $table->dropColumn([
                'application_number',
                'payment_token',
                'enrollment_fee_amount',
                'payment_status',
                'paid_at',
                'expires_at',
            ]);
        });
    }
};
