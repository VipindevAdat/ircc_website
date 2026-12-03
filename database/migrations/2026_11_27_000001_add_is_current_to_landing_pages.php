<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('landing_pages', 'is_current')) {
            Schema::table('landing_pages', function (Blueprint $table) {
                $table->boolean('is_current')->default(false)->after('is_active');
            });

            DB::table('landing_pages')->where('year', 2026)->update(['is_current' => true]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('landing_pages', 'is_current')) {
            Schema::table('landing_pages', function (Blueprint $table) {
                $table->dropColumn('is_current');
            });
        }
    }
};
