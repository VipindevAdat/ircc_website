<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            // null = unanswered (accounts created before this field existed), 1 = affiliated, 0 = not
            $table->boolean('is_gyra_affiliated')->nullable()->after('hear_about_us');
        });
    }

    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropColumn('is_gyra_affiliated');
        });
    }
};
