<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Services\ReceiptReader;
use App\Services\ReceiptReadException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExpenseApiTest extends TestCase
{
    use RefreshDatabase;

    private const READ_RESULT = [
        'merchant' => 'الدانوب',
        'vat_number' => '300123456700003',
        'invoice_date' => '2026-11-02',
        'subtotal' => 200.00,
        'vat_amount' => 30.00,
        'total' => 230.00,
        'currency' => 'SAR',
        'category' => 'groceries',
        'items' => [['name' => 'حليب', 'quantity' => 2, 'total' => 14.5]],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake();
    }

    private function fakeReader(array|\Throwable $result): void
    {
        $this->app->instance(ReceiptReader::class, new class($result) implements ReceiptReader
        {
            public function __construct(private array|\Throwable $result) {}

            public function read(string $imageBytes, string $mimeType): array
            {
                if ($this->result instanceof \Throwable) {
                    throw $this->result;
                }

                return $this->result;
            }
        });
    }

    public function test_scanning_a_receipt_creates_an_expense(): void
    {
        $this->fakeReader(self::READ_RESULT);

        $response = $this->post('/api/receipts', [
            'receipt' => UploadedFile::fake()->create('receipt.jpg', 50, 'image/jpeg'),
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('merchant', 'الدانوب')
            ->assertJsonPath('total', '230.00')
            ->assertJsonPath('needs_review', false)
            ->assertJsonMissingPath('receipt_path');

        $expense = Expense::first();
        Storage::assertExists($expense->receipt_path);
    }

    public function test_numbers_that_do_not_add_up_are_flagged_for_review(): void
    {
        $this->fakeReader([...self::READ_RESULT, 'total' => 250.00]);

        $this->post('/api/receipts', ['receipt' => UploadedFile::fake()->create('r.jpg', 50, 'image/jpeg')], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('needs_review', true)
            ->assertJsonCount(1, 'review_notes');
    }

    public function test_unreadable_image_returns_422_and_saves_nothing(): void
    {
        $this->fakeReader(new ReceiptReadException('الصورة لا تبدو فاتورة أو إيصالاً'));

        $this->post('/api/receipts', ['receipt' => UploadedFile::fake()->create('cat.jpg', 50, 'image/jpeg')], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'الصورة لا تبدو فاتورة أو إيصالاً');

        $this->assertDatabaseCount('expenses', 0);
    }

    public function test_rejects_non_image_upload(): void
    {
        $this->fakeReader(self::READ_RESULT);

        $this->post('/api/receipts', ['receipt' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('receipt');
    }

    public function test_user_can_correct_an_expense(): void
    {
        $expense = Expense::factory()->create(['needs_review' => true, 'category' => 'other']);

        $this->patchJson("/api/expenses/{$expense->id}", ['category' => 'food'])
            ->assertOk()
            ->assertJsonPath('category', 'food')
            ->assertJsonPath('needs_review', false);
    }

    public function test_rejects_unknown_category(): void
    {
        $expense = Expense::factory()->create();

        $this->patchJson("/api/expenses/{$expense->id}", ['category' => 'casino'])
            ->assertJsonValidationErrors('category');
    }

    public function test_monthly_summary_groups_by_category(): void
    {
        Expense::factory()->create(['invoice_date' => '2026-11-01', 'category' => 'food', 'total' => 50, 'vat_amount' => 6.52]);
        Expense::factory()->create(['invoice_date' => '2026-11-15', 'category' => 'food', 'total' => 30, 'vat_amount' => 3.91]);
        Expense::factory()->create(['invoice_date' => '2026-11-20', 'category' => 'transport', 'total' => 100, 'vat_amount' => 13.04]);
        Expense::factory()->create(['invoice_date' => '2026-10-31', 'category' => 'food', 'total' => 999]);

        $this->getJson('/api/summary?month=2026-11')
            ->assertOk()
            ->assertJsonPath('total', 180)
            ->assertJsonPath('count', 3)
            ->assertJsonPath('vat_total', 23.47)
            ->assertJsonPath('by_category.0.category', 'transport')
            ->assertJsonPath('by_category.1.total', 80);
    }

    public function test_month_filter_is_validated(): void
    {
        $this->getJson('/api/expenses?month=november')->assertJsonValidationErrors('month');
    }
}
