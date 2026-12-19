<?php

namespace App\Support;

use App\Traits\GivebutterHelper;

/**
 * Server-side coupon rules (customer checkout / PaymentController, admin add payment).
 * All discounts apply only to unpaid student-line totals; adult attendee amounts stay full price.
 * Exception: IRCC1 charges a flat $1.00 total (entire checkout), not student-only.
 * IGNITE1: every unpaid participant (student or adult) is charged a flat IGNITE1_PRICE (never raised above their normal price).
 * RISE150: unpaid regular-rate student slots repriced toward early-bird (computed in GivebutterHelper::user_payments).
 */
class PaymentCoupon
{
    public const VALID_CODES = ['Save10', 'Save5', 'Save25', 'RISE150', 'LIFO10', 'IRCC1', 'IGNITE1'];

    public const RISE150_LABEL = 'RISE early bird benefit activated';

    /** IGNITE1: flat registration price per participant (student or adult), in rupees. */
    public const IGNITE1_PRICE = 1000.0;

    public const IGNITE1_LABEL = 'IGNITE1 rate: Rs. 1000 per participant';

    /**
     * Normalize user input (e.g. rise150 → RISE150) before validation / storage.
     */
    public static function canonicalize(string $code): string
    {
        $code = trim($code);
        if (strcasecmp($code, 'RISE150') === 0) {
            return 'RISE150';
        }
        if (strcasecmp($code, 'IGNITE1') === 0) {
            return 'IGNITE1';
        }

        return $code;
    }

    public static function isValid(?string $code): bool
    {
        $code = trim((string) $code);

        if ($code === '') {
            return true;
        }

        $code = self::canonicalize($code);

        return in_array($code, self::VALID_CODES, true);
    }

    /**
     * RISE150 dollar discount for unpaid regular-rate students (must match dashboard amount payable math).
     */
    public static function rise150UnpaidStudentDiscountAmount(int $registrationId): float
    {
        $calculator = new class
        {
            use GivebutterHelper;
        };

        $summary = $calculator->user_payments($registrationId);

        return (float) str_replace(',', '', $summary['rise150_student_discount'] ?? '0');
    }

    /**
     * IGNITE1 discount for unpaid participants: sum of (normal price - IGNITE1_PRICE), never below 0
     * (must match dashboard amount payable math).
     */
    public static function ignite1UnpaidDiscountAmount(int $registrationId): float
    {
        $calculator = new class
        {
            use GivebutterHelper;
        };

        $summary = $calculator->user_payments($registrationId);

        return (float) str_replace(',', '', $summary['ignite1_discount'] ?? '0');
    }

    /**
     * @param  float|null  $explicitTotalWhenNoCoupon  When no coupon: charge this total (e.g. admin override) instead of student+adult from summary
     * @return array{amount: float, discount_amount: float, original_amount: float, coupon_code: ?string}
     */
    public static function apply(
        ?string $couponCode,
        float $studentPayable,
        float $adultPayable,
        ?int $registrationId = null,
        ?float $explicitTotalWhenNoCoupon = null
    ): array {
        $studentPayable = round(max(0, $studentPayable), 2);
        $adultPayable = round(max(0, $adultPayable), 2);
        $defaultTotal = round($studentPayable + $adultPayable, 2);

        $couponCode = self::canonicalize(trim((string) $couponCode));

        if ($couponCode === '') {
            $total = ($explicitTotalWhenNoCoupon !== null && is_finite($explicitTotalWhenNoCoupon) && $explicitTotalWhenNoCoupon >= 0)
                ? round($explicitTotalWhenNoCoupon, 2)
                : $defaultTotal;

            return [
                'amount' => $total,
                'discount_amount' => 0.0,
                'original_amount' => $total,
                'coupon_code' => null,
            ];
        }

        if (! in_array($couponCode, self::VALID_CODES, true)) {
            throw new \InvalidArgumentException('Invalid coupon code.');
        }

        $originalAmount = $defaultTotal;

        if ($couponCode === 'RISE150') {
            if ($registrationId === null) {
                throw new \InvalidArgumentException('Invalid coupon code.');
            }
            $studentDiscount = self::rise150UnpaidStudentDiscountAmount($registrationId);
            $discountAmount = round(min($studentDiscount, $studentPayable), 2);
            $amount = round(max($adultPayable + $studentPayable - $discountAmount, 0), 2);

            return [
                'amount' => (float) $amount,
                'discount_amount' => (float) $discountAmount,
                'original_amount' => $originalAmount,
                'coupon_code' => 'RISE150',
            ];
        }

        if ($couponCode === 'IGNITE1') {
            if ($registrationId === null) {
                throw new \InvalidArgumentException('Invalid coupon code.');
            }
            $discountAmount = round(min(self::ignite1UnpaidDiscountAmount($registrationId), $originalAmount), 2);
            $amount = round(max($originalAmount - $discountAmount, 0), 2);

            return [
                'amount' => (float) $amount,
                'discount_amount' => (float) $discountAmount,
                'original_amount' => $originalAmount,
                'coupon_code' => 'IGNITE1',
            ];
        }

        if ($couponCode === 'IRCC1') {
            $amount = 1.00;
            $discountAmount = round(max(0, $originalAmount - 1.00), 2);
        } else {
            $percentMap = [
                'Save5' => 5,
                'Save10' => 10,
                'Save25' => 25,
                'LIFO10' => 10,
            ];
            $percent = $percentMap[$couponCode] ?? 0;
            $discountAmount = $percent > 0 ? round(($studentPayable * $percent) / 100, 2) : 0.0;
            $amount = round(max($adultPayable + $studentPayable - $discountAmount, 0), 2);
        }

        return [
            'amount' => round((float) $amount, 2),
            'discount_amount' => round((float) $discountAmount, 2),
            'original_amount' => $originalAmount,
            'coupon_code' => $couponCode,
        ];
    }
}
