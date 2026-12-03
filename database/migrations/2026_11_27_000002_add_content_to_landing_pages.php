<?php

use App\Support\LandingContent;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('landing_pages', 'content')) {
            Schema::table('landing_pages', function (Blueprint $table) {
                $table->json('content')->nullable()->after('title');
            });

            // Save the text the 2026 page shows today, so it is kept with that year.
            DB::table('landing_pages')->where('year', 2026)->whereNull('content')->update([
                'content' => json_encode(LandingContent::defaults(2026), JSON_UNESCAPED_UNICODE),
            ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('landing_pages', 'content')) {
            Schema::table('landing_pages', function (Blueprint $table) {
                $table->dropColumn('content');
            });
        }
    }
};
