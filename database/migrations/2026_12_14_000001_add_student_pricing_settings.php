<?php

use Illuminate\Database\Migrations\Migration;
use App\Models\Setting;

return new class extends Migration
{
    /** Seeded from the values previously hardcoded in config/ircc.php, so pricing is unchanged. */
    private function rows(): array
    {
        return [
            ['student_price_early', 'Student Price (Early)', 'text', '150', '150'],
            ['student_price_regular', 'Student Price (Regular)', 'text', '200', '200'],
            ['student_regular_pricing_starts_at', 'Regular Student Price Starts On', 'date', '', '2026-04-01'],
        ];
    }

    public function up(): void
    {
        foreach ($this->rows() as [$code, $title, $type, $placeholder, $value]) {
            Setting::firstOrCreate(
                ['code' => $code],
                [
                    'field_type' => $type,
                    'dataset' => null,
                    'data_source' => '',
                    'title' => $title,
                    'placeholder' => $placeholder,
                    'value' => $value,
                    'status' => 1,
                ]
            );
        }
    }

    public function down(): void
    {
        Setting::whereIn('code', array_column($this->rows(), 0))->delete();
    }
};
