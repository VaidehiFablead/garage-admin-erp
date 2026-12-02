<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('plans')) {
            Schema::table('plans', function (Blueprint $table) {
                if (!Schema::hasColumn('plans', 'discount_percent')) {
                    $table->decimal('discount_percent', 5, 2)->nullable()->after('price');
                }
                if (!Schema::hasColumn('plans', 'final_price')) {
                    $table->decimal('final_price', 10, 2)->nullable()->after('discount_percent');
                }
                if (!Schema::hasColumn('plans', 'renewal_price')) {
                    $table->decimal('renewal_price', 10, 2)->nullable()->after('final_price');
                }
                if (!Schema::hasColumn('plans', 'total_price')) {
                    $table->decimal('total_price', 10, 2)->nullable()->after('total_amount');
                }
                if (!Schema::hasColumn('plans', 'billing_anchor_day')) {
                    $table->unsignedTinyInteger('billing_anchor_day')->nullable()->after('duration');
                }
                if (!Schema::hasColumn('plans', 'sub_modules')) {
                    $table->longText('sub_modules')->nullable()->after('features');
                }
                if (!Schema::hasColumn('plans', 'is_gst')) {
                    $table->boolean('is_gst')->default(false)->after('is_active');
                }
                if (!Schema::hasColumn('plans', 'gst_type')) {
                    $table->string('gst_type', 20)->default('withoutGst')->after('is_gst');
                }
                if (!Schema::hasColumn('plans', 'gst_rate')) {
                    $table->decimal('gst_rate', 5, 2)->default(0.00)->after('gst_type');
                }
                if (!Schema::hasColumn('plans', 'gst_percentage')) {
                    $table->decimal('gst_percentage', 5, 2)->default(0.00)->after('gst_rate');
                }
                if (!Schema::hasColumn('plans', 'gst_number')) {
                    $table->string('gst_number', 50)->nullable()->after('gst_percentage');
                }
                if (!Schema::hasColumn('plans', 'state')) {
                    $table->string('state', 255)->nullable()->after('gst_number');
                }
                if (!Schema::hasColumn('plans', 'state_code')) {
                    $table->string('state_code', 50)->nullable()->after('state');
                }
                if (!Schema::hasColumn('plans', 'base_amount')) {
                    $table->decimal('base_amount', 10, 2)->nullable()->after('state_code');
                }
                if (!Schema::hasColumn('plans', 'tax_amount')) {
                    $table->decimal('tax_amount', 10, 2)->nullable()->after('base_amount');
                }
                if (!Schema::hasColumn('plans', 'gst_amount')) {
                    $table->decimal('gst_amount', 10, 2)->nullable()->after('tax_amount');
                }
                if (!Schema::hasColumn('plans', 'cgst_amount')) {
                    $table->decimal('cgst_amount', 10, 2)->nullable()->after('gst_amount');
                }
                if (!Schema::hasColumn('plans', 'sgst_amount')) {
                    $table->decimal('sgst_amount', 10, 2)->nullable()->after('cgst_amount');
                }
                if (!Schema::hasColumn('plans', 'igst_amount')) {
                    $table->decimal('igst_amount', 10, 2)->nullable()->after('sgst_amount');
                }
            });

            // Backfill billing_anchor_day from start_date or end_date
            try {
                DB::statement("UPDATE plans SET billing_anchor_day = DAY(start_date) WHERE start_date IS NOT NULL AND (billing_anchor_day IS NULL OR billing_anchor_day = 0)");
                DB::statement("UPDATE plans SET billing_anchor_day = DAY(end_date) WHERE end_date IS NOT NULL AND (billing_anchor_day IS NULL OR billing_anchor_day = 0)");
                DB::statement("UPDATE plans SET billing_anchor_day = 1 WHERE billing_anchor_day IS NULL OR billing_anchor_day = 0");
            } catch (\Throwable $e) {
                // Ignore backfill errors on SQLite / non-MySQL environments
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('plans')) {
            Schema::table('plans', function (Blueprint $table) {
                $cols = [
                    'discount_percent', 'final_price', 'renewal_price', 'total_price',
                    'billing_anchor_day', 'sub_modules',
                    'is_gst', 'gst_type', 'gst_rate', 'gst_percentage',
                    'gst_number', 'state', 'state_code', 'base_amount',
                    'tax_amount', 'gst_amount', 'cgst_amount', 'sgst_amount', 'igst_amount',
                ];
                foreach ($cols as $col) {
                    if (Schema::hasColumn('plans', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
