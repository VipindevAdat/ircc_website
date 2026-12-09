<?php

use Illuminate\Database\Migrations\Migration;
use App\Models\Setting;

return new class extends Migration
{
    public function up(): void
    {
        // Flat price for GYRA-affiliated participants (student and adult). Blank = GYRA pricing disabled.
        Setting::firstOrCreate(
            ['code' => 'gyra_affiliated_price'],
            [
                'field_type' => 'text',
                'dataset' => null,
                'data_source' => '',
                'title' => 'GYRA Affiliated Price',
                'placeholder' => 'e.g. 100',
                'value' => '',
                'status' => 1,
            ]
        );
    }

    public function down(): void
    {
        Setting::where('code', 'gyra_affiliated_price')->delete();
    }
};
