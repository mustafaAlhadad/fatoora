<?php

namespace Tests\Unit;

use App\Services\ClaudeReceiptReader;
use App\Services\GeminiReceiptReader;
use App\Services\ReceiptReader;
use App\Services\ReceiptReadException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GeminiReceiptReaderTest extends TestCase
{
    private function geminiReturns(array $json): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => json_encode($json)]]]]],
            ]),
        ]);
    }

    public function test_reads_receipt_fields(): void
    {
        $this->geminiReturns([
            'is_receipt' => true, 'merchant' => 'بنده', 'vat_number' => null, 'invoice_date' => '2026-11-20',
            'subtotal' => 100, 'vat_amount' => 15, 'total' => 115, 'currency' => 'SAR',
            'category' => 'groceries', 'items' => [],
        ]);

        $data = (new GeminiReceiptReader('key', 'gemini-3.5-flash-lite'))->read('img', 'image/jpeg');

        $this->assertSame('بنده', $data['merchant']);
        $this->assertArrayNotHasKey('is_receipt', $data);
        Http::assertSent(fn (Request $r) => $r->hasHeader('x-goog-api-key', 'key')
            && str_contains($r->url(), 'models/gemini-3.5-flash-lite:generateContent')
            && $r['generationConfig']['responseMimeType'] === 'application/json'
            && $r['contents'][0]['parts'][0]['inlineData']['data'] === base64_encode('img'));
    }

    public function test_non_receipt_image_is_rejected(): void
    {
        $this->geminiReturns(['is_receipt' => false, 'total' => 0]);

        $this->expectExceptionMessage('الصورة لا تبدو فاتورة أو إيصالاً');
        (new GeminiReceiptReader('key', 'm'))->read('img', 'image/jpeg');
    }

    public function test_rate_limit_message(): void
    {
        Http::fake(['*' => Http::response(['error' => ['message' => 'quota']], 429)]);

        $this->expectException(ReceiptReadException::class);
        $this->expectExceptionMessage('حد الطلبات المجانية');
        (new GeminiReceiptReader('key', 'm'))->read('img', 'image/jpeg');
    }

    public function test_ai_provider_setting_selects_the_reader(): void
    {
        config(['services.ai_provider' => 'gemini']);
        $this->assertInstanceOf(GeminiReceiptReader::class, app(ReceiptReader::class));

        config(['services.ai_provider' => 'claude']);
        $this->assertInstanceOf(ClaudeReceiptReader::class, app(ReceiptReader::class));
    }

    public function test_missing_key(): void
    {
        $this->expectExceptionMessage('GEMINI_API_KEY');
        (new GeminiReceiptReader(null, 'm'))->read('img', 'image/jpeg');
    }
}
