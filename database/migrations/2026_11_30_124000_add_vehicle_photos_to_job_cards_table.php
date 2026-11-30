<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('job_cards') && !Schema::hasColumn('job_cards', 'vehicle_photos')) {
            Schema::table('job_cards', function (Blueprint $table) {
                $table->text('vehicle_photos')->nullable()->after('vehicle_no');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('job_cards') && Schema::hasColumn('job_cards', 'vehicle_photos')) {
            Schema::table('job_cards', function (Blueprint $table) {
                $table->dropColumn('vehicle_photos');
            });
        }
    }
};
