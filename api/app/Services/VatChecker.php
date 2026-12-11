<?php

namespace App\Services;

/**
 * Sanity checks on numbers read from a receipt.
 *
 * Saudi VAT is 15%, so on a standard tax invoice subtotal + VAT should equal the total
 * and the VAT should be 15% of the subtotal. When the numbers don't add up, the
 * expense is flagged for the user to review instead of being trusted silently.
 */
class VatChecker
{
    public const RATE = 0.15;

    private const TOLERANCE = 0.05; // SAR, for rounding on printed receipts

    /** @return list<string> Review notes in Arabic; empty when everything checks out */
    public function check(?float $subtotal, ?float $vat, float $total, ?string $vatNumber): array
    {
        $notes = [];

        if ($total <= 0) {
            $notes[] = 'الإجمالي غير صالح';
        }

        if ($subtotal !== null && $vat !== null) {
            if (abs($subtotal + $vat - $total) > self::TOLERANCE) {
                $notes[] = 'المبلغ قبل الضريبة + الضريبة لا يساوي الإجمالي';
            }
            if ($subtotal > 0 && abs($subtotal * self::RATE - $vat) > max(self::TOLERANCE, $subtotal * 0.005)) {
                $notes[] = 'قيمة الضريبة لا تساوي 15% من المبلغ قبل الضريبة';
            }
        }

        // Saudi VAT registration numbers are 15 digits, starting and ending with 3
        if ($vatNumber !== null && ! preg_match('/^3\d{13}3$/', $vatNumber)) {
            $notes[] = 'الرقم الضريبي للمنشأة غير مكتمل أو بصيغة غير صحيحة';
        }

        return $notes;
    }
}
