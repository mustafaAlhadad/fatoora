<?php

namespace App\Services;

use App\Models\Expense;

/**
 * The instructions and JSON schema shared by every ReceiptReader implementation,
 * so Claude and Gemini are asked exactly the same thing.
 */
final class ReceiptFormat
{
    public const PROMPT = <<<'TXT'
        Read this receipt or tax invoice. It is usually from Saudi Arabia and may be in Arabic, English or both.

        - merchant: the store or company name as printed (keep Arabic if printed in Arabic).
        - vat_number: the 15-digit VAT registration number (الرقم الضريبي) if printed, otherwise null.
        - invoice_date: YYYY-MM-DD. Convert Hijri dates to Gregorian.
        - subtotal, vat_amount: amounts before VAT and the VAT itself, null if not printed.
        - total: the final amount paid.
        - currency: ISO code, SAR unless another currency is clearly shown.
        - category: the best fit from the allowed list.
        - items: line items with name, quantity and line total. Empty list if not readable.
        - is_receipt: false if the image is not a receipt or invoice.

        Copy numbers exactly as printed; do not correct or recompute them.
        TXT;

    public static function schema(): array
    {
        $nullableNumber = ['type' => ['number', 'null']];
        $nullableString = ['type' => ['string', 'null']];

        return [
            'type' => 'object',
            'properties' => [
                'is_receipt' => ['type' => 'boolean'],
                'merchant' => ['type' => 'string'],
                'vat_number' => $nullableString,
                'invoice_date' => ['type' => 'string'],
                'subtotal' => $nullableNumber,
                'vat_amount' => $nullableNumber,
                'total' => ['type' => 'number'],
                'currency' => ['type' => 'string'],
                'category' => ['type' => 'string', 'enum' => Expense::CATEGORIES],
                'items' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'name' => ['type' => 'string'],
                            'quantity' => ['type' => 'number'],
                            'total' => ['type' => 'number'],
                        ],
                        'required' => ['name', 'quantity', 'total'],
                        'additionalProperties' => false,
                    ],
                ],
            ],
            'required' => ['is_receipt', 'merchant', 'vat_number', 'invoice_date', 'subtotal', 'vat_amount', 'total', 'currency', 'category', 'items'],
            'additionalProperties' => false,
        ];
    }

    /** Decode the model's JSON and reject images that aren't receipts. */
    public static function parse(string $json): array
    {
        $data = json_decode($json, true);
        if (! is_array($data) || ! isset($data['is_receipt'], $data['total'])) {
            throw new ReceiptReadException('استجابة غير متوقعة من النموذج');
        }
        if (! $data['is_receipt']) {
            throw new ReceiptReadException('الصورة لا تبدو فاتورة أو إيصالاً');
        }

        unset($data['is_receipt']);

        return $data;
    }
}
