<?php

namespace App\Services;

interface ReceiptReader
{
    /**
     * Read a receipt image and return its fields:
     * merchant, vat_number, invoice_date, subtotal, vat_amount, total, currency, category, items.
     *
     * @throws ReceiptReadException
     */
    public function read(string $imageBytes, string $mimeType): array;
}
