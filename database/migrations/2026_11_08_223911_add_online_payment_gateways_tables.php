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
        Schema::create('payment_gateway_configs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->string('provider'); // paystack, flutterwave, korapay
            $table->boolean('is_enabled')->default(false);
            $table->boolean('is_default')->default(false);
            $table->string('mode')->default('test'); // test, live
            $table->text('public_key')->nullable();
            $table->text('secret_key')->nullable();
            $table->text('webhook_secret')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique(['branch_id', 'provider']);
            $table->index(['branch_id', 'is_enabled', 'is_default'], 'pay_gw_cfg_branch_enabled_default_idx');
        });

        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignUuid('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->foreignUuid('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignUuid('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->string('provider'); // paystack, flutterwave, korapay
            $table->string('reference')->unique();
            $table->string('provider_reference')->nullable();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 10)->default('NGN');
            $table->string('status')->default('pending'); // pending, successful, failed, abandoned
            $table->text('checkout_url')->nullable();
            $table->string('customer_email');
            $table->string('customer_name')->nullable();
            $table->text('callback_url')->nullable();
            $table->json('raw_response')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->uuid('initiated_by')->nullable();
            $table->timestamps();

            $table->index(['branch_id', 'invoice_id', 'status']);
            $table->index(['provider', 'reference']);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->string('provider')->nullable()->after('bank_account_id');
            $table->uuid('payment_transaction_id')->nullable()->after('provider');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['provider', 'payment_transaction_id']);
        });

        Schema::dropIfExists('payment_transactions');
        Schema::dropIfExists('payment_gateway_configs');
    }
};
