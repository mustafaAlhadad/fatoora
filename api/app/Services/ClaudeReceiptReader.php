<?php

namespace App\Services;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIStatusException;

class ClaudeReceiptReader implements ReceiptReader
{
    public function __construct(private Client $client, private string $model)
    {
    }

    public function read(string $imageBytes, string $mimeType): array
    {
        try {
            $message = $this->client->beta->messages->create(
                model: $this->model,
                maxTokens: 16000,
                betas: ['server-side-fallback-2026-07-01'],
                fallbacks: 'default',
                outputConfig: [
                    'effort' => 'medium',
                    'format' => ['type' => 'json_schema', 'schema' => ReceiptFormat::schema()],
                ],
                messages: [[
                    'role' => 'user',
                    'content' => [
                        [
                            'type' => 'image',
                            'source' => ['type' => 'base64', 'mediaType' => $mimeType, 'data' => base64_encode($imageBytes)],
                        ],
                        ['type' => 'text', 'text' => ReceiptFormat::PROMPT],
                    ],
                ]],
            );
        } catch (APIStatusException $e) {
            throw new ReceiptReadException("خطأ من خدمة الذكاء الاصطناعي ({$e->status})", previous: $e);
        } catch (APIConnectionException $e) {
            throw new ReceiptReadException('تعذر الاتصال بخدمة الذكاء الاصطناعي', previous: $e);
        }

        if ($message->stopReason === 'refusal') {
            throw new ReceiptReadException('تعذرت قراءة هذه الصورة');
        }

        $text = '';
        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                $text .= $block->text;
            }
        }

        return ReceiptFormat::parse($text);
    }
}
