<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('modules')) {
            return;
        }

        $exists = DB::table('modules')->where('module', 'Job Card')->exists();
        if (!$exists) {
            if (!DB::table('modules')->where('id', 16)->exists()) {
                DB::table('modules')->insert([
                    'id' => 16,
                    'module' => 'Job Card',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                DB::table('modules')->insert([
                    'module' => 'Job Card',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('modules')) {
            DB::table('modules')->where('id', 16)->where('module', 'Job Card')->delete();
        }
    }
};
