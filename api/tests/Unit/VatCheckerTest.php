<?php

namespace Tests\Unit;

use App\Services\VatChecker;
use PHPUnit\Framework\TestCase;

class VatCheckerTest extends TestCase
{
    private VatChecker $checker;

    protected function setUp(): void
    {
        $this->checker = new VatChecker;
    }

    public function test_valid_tax_invoice_has_no_notes(): void
    {
        $this->assertSame([], $this->checker->check(100.00, 15.00, 115.00, '300123456700003'));
    }

    public function test_allows_small_rounding_difference(): void
    {
        $this->assertSame([], $this->checker->check(86.96, 13.04, 100.01, null));
    }

    public function test_flags_total_that_does_not_add_up(): void
    {
        $notes = $this->checker->check(100.00, 15.00, 120.00, null);
        $this->assertContains('المبلغ قبل الضريبة + الضريبة لا يساوي الإجمالي', $notes);
    }

    public function test_flags_wrong_vat_rate(): void
    {
        $notes = $this->checker->check(100.00, 5.00, 105.00, null);
        $this->assertContains('قيمة الضريبة لا تساوي 15% من المبلغ قبل الضريبة', $notes);
    }

    public function test_flags_malformed_vat_number(): void
    {
        $notes = $this->checker->check(null, null, 50.00, '12345');
        $this->assertCount(1, $notes);
    }

    public function test_receipt_without_breakdown_only_checks_total(): void
    {
        $this->assertSame([], $this->checker->check(null, null, 42.50, null));
    }
}
