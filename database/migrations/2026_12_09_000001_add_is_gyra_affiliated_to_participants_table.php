<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('participants', function (Blueprint $table) {
            // null = unanswered (legacy rows / auto-added registrant), 1 = affiliated, 0 = not affiliated
            $table->boolean('is_gyra_affiliated')->nullable()->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('participants', function (Blueprint $table) {
            $table->dropColumn('is_gyra_affiliated');
        });
    }
};
