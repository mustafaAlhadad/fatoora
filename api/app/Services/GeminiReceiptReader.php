<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Reads receipts with the Gemini REST API (generateContent).
 * Uses Laravel's HTTP client directly, so no extra package is needed.
 */
class GeminiReceiptReader implements ReceiptReader
{
    private const ENDPOINT = 'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent';

    public function __construct(private ?string $apiKey, private string $model)
    {
    }

    public function read(string $imageBytes, string $mimeType): array
    {
        if (! $this->apiKey) {
            throw new ReceiptReadException('مفتاح GEMINI_API_KEY غير موجود في ملف .env');
        }

        try {
            $response = Http::withHeaders(['x-goog-api-key' => $this->apiKey])
                ->timeout(90)
                ->post(sprintf(self::ENDPOINT, $this->model), [
                    'contents' => [[
                        'role' => 'user',
                        'parts' => [
                            ['inlineData' => ['mimeType' => $mimeType, 'data' => base64_encode($imageBytes)]],
                            ['text' => ReceiptFormat::PROMPT],
                        ],
                    ]],
                    'generationConfig' => [
                        'responseMimeType' => 'application/json',
                        'responseJsonSchema' => ReceiptFormat::schema(),
                    ],
                ]);
        } catch (ConnectionException $e) {
            throw new ReceiptReadException('تعذر الاتصال بخدمة Gemini', previous: $e);
        }

        if ($response->status() === 429) {
            throw new ReceiptReadException('تم تجاوز حد الطلبات المجانية في Gemini، حاول بعد قليل');
        }
        if ($response->serverError()) {
            throw new ReceiptReadException('خدمة Gemini مزدحمة الآن، حاول بعد قليل أو غيّر GEMINI_MODEL');
        }
        if ($response->failed()) {
            $message = (string) $response->json('error.message', '');
            if (str_contains($message, 'API key')) {
                throw new ReceiptReadException('مفتاح GEMINI_API_KEY غير صحيح');
            }
            throw new ReceiptReadException("خطأ من Gemini ({$response->status()})");
        }

        $text = collect($response->json('candidates.0.content.parts', []))->pluck('text')->filter()->implode('');
        if ($text === '') {
            throw new ReceiptReadException('تعذرت قراءة هذه الصورة');
        }

        return ReceiptFormat::parse($text);
    }
}
