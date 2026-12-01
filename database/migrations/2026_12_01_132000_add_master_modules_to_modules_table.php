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

        $requiredModules = [
            ['id' => 1,  'module' => 'Items'],
            ['id' => 16, 'module' => 'Job Card'],
            ['id' => 18, 'module' => 'Categories'],
            ['id' => 19, 'module' => 'Brands'],
            ['id' => 20, 'module' => 'Labour Services'],
            ['id' => 22, 'module' => 'Units'],
            ['id' => 51, 'module' => 'Type Master'],
            ['id' => 52, 'module' => 'Material Master'],
        ];

        foreach ($requiredModules as $mod) {
            if (!DB::table('modules')->where('id', $mod['id'])->exists()
                && !DB::table('modules')->where('module', $mod['module'])->exists()) {
                DB::table('modules')->insert([
                    'id' => $mod['id'],
                    'module' => $mod['module'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('modules')) {
            DB::table('modules')->whereIn('id', [18, 19, 20, 22, 51, 52])->delete();
        }
    }
};
