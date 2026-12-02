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
        if (!Schema::hasTable('transactions')) {
            Schema::create('transactions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->unsignedBigInteger('plan_id')->nullable()->index();
                $table->unsignedBigInteger('client_id')->nullable()->index();
                $table->string('razorpay_order_id')->nullable()->index();
                $table->string('razorpay_payment_id')->nullable()->index();
                $table->string('razorpay_signature')->nullable();
                $table->decimal('amount', 12, 2)->default(0.00);
                $table->string('currency', 20)->default('INR');
                $table->string('status', 50)->default('paid');
                $table->string('payment_method', 50)->default('Razorpay');
                $table->string('payment_type', 50)->default('renewal');
                $table->date('period_start')->nullable();
                $table->date('period_end')->nullable();
                $table->text('description')->nullable();
                $table->string('gst_type', 50)->nullable();
                $table->decimal('gst_rate', 5, 2)->nullable();
                $table->decimal('base_amount', 12, 2)->nullable();
                $table->decimal('tax_amount', 12, 2)->nullable();
                $table->decimal('cgst_amount', 12, 2)->nullable();
                $table->decimal('sgst_amount', 12, 2)->nullable();
                $table->decimal('igst_amount', 12, 2)->nullable();
                $table->decimal('total_amount', 12, 2)->nullable();
                $table->string('client_gstin', 50)->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
