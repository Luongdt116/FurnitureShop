<?php

namespace Tests\Unit\Services;

use App\Services\GeminiClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class GeminiClientUnitTest extends TestCase
{
    public function test_missing_provider_configuration_returns_null_without_sending_a_request(): void
    {
        Http::fake();
        config(['services.gemini.api_key' => null]);

        $result = app(GeminiClient::class)->respond('Tìm sofa', []);

        $this->assertNull($result);
        Http::assertNothingSent();
    }

    public function test_successful_response_uses_server_key_redacts_personal_data_and_limits_output(): void
    {
        config([
            'services.gemini.api_key' => 'test-secret-key',
            'services.gemini.model' => 'gemini-test-model',
            'services.gemini.base_url' => 'https://generativelanguage.googleapis.com/v1beta',
        ]);
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'status' => 'completed',
                'usage' => ['total_tokens' => 30],
                'steps' => [[
                    'type' => 'model_output',
                    'content' => [[
                        'type' => 'text',
                        'text' => json_encode([
                            'response' => 'Đã tìm được sofa phù hợp.',
                            'product_ids' => [12, '13', 'invalid', 12, 14, 15, 16, 17],
                            'suggested_questions' => ['Có màu khác?', '', 'Kích thước bao nhiêu?'],
                        ], JSON_UNESCAPED_UNICODE),
                    ]],
                ]],
            ]),
        ]);

        $result = app(GeminiClient::class)->respond(
            'Tôi tên là Nguyễn Văn An, email an@example.test, số 0901234567 muốn tìm sofa.',
            [['id' => 12, 'name' => 'Sofa thật']],
            ['room_type' => 'Phòng khách', 'notes' => 'Ghi chú riêng không gửi provider'],
        );

        $this->assertSame([
            'response' => 'Đã tìm được sofa phù hợp.',
            'product_ids' => [12, 13, 14, 15, 16],
            'suggested_questions' => ['Có màu khác?', 'Kích thước bao nhiêu?'],
        ], $result);

        Http::assertSent(function (Request $request): bool {
            $body = (string) $request->data()['input'];

            return $request->url() === 'https://generativelanguage.googleapis.com/v1beta/interactions'
                && $request->hasHeader('x-goog-api-key', 'test-secret-key')
                && str_contains($body, '[đã ẩn email]')
                && str_contains($body, '[đã ẩn số điện thoại]')
                && str_contains($body, '[đã ẩn tên]')
                && ! str_contains($body, 'Ghi chú riêng không gửi provider')
                && $request->data()['store'] === false;
        });

        $this->assertStringNotContainsString('test-secret-key', json_encode($result));
    }

    public function test_unapproved_provider_host_is_rejected_without_network_request(): void
    {
        Log::spy();
        Http::fake();
        config([
            'services.gemini.api_key' => 'test-secret-key',
            'services.gemini.model' => 'gemini-test-model',
            'services.gemini.base_url' => 'https://attacker.example/v1beta',
        ]);

        $this->assertNull(app(GeminiClient::class)->respond('Tìm sofa', []));
        Http::assertNothingSent();
        Log::shouldHaveReceived('warning')->once()->with('Gemini chatbot base URL is not an approved HTTPS endpoint.');
    }

    public function test_malformed_provider_json_returns_null_and_does_not_log_request_content_or_key(): void
    {
        Log::spy();
        config([
            'services.gemini.api_key' => 'test-secret-key',
            'services.gemini.model' => 'gemini-test-model',
            'services.gemini.base_url' => 'https://generativelanguage.googleapis.com/v1beta',
        ]);
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'steps' => [[
                    'type' => 'model_output',
                    'content' => [['type' => 'text', 'text' => '{invalid json']],
                ]],
            ]),
        ]);

        $this->assertNull(app(GeminiClient::class)->respond('private query text', []));

        Log::shouldHaveReceived('warning')->once()->withArgs(function (string $message, array $context): bool {
            return $message === 'Gemini chatbot request failed.'
                && ! str_contains(json_encode($context), 'test-secret-key')
                && ! str_contains(json_encode($context), 'private query text');
        });
    }

    public function test_quota_response_falls_back_without_retrying_or_logging_the_key(): void
    {
        Log::spy();
        config([
            'services.gemini.api_key' => 'test-secret-key',
            'services.gemini.model' => 'gemini-test-model',
            'services.gemini.base_url' => 'https://generativelanguage.googleapis.com/v1beta',
        ]);
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(['error' => 'quota exceeded'], 429),
        ]);

        $this->assertNull(app(GeminiClient::class)->respond('Tìm sofa', []));

        Http::assertSentCount(1);
        Log::shouldHaveReceived('warning')->once()->withArgs(function (string $message, array $context): bool {
            return $message === 'Gemini chatbot provider returned an error.'
                && $context['status'] === 429
                && ! str_contains(json_encode($context), 'test-secret-key');
        });
    }

    public function test_temporary_provider_server_error_retries_then_returns_fallback(): void
    {
        config([
            'services.gemini.api_key' => 'test-secret-key',
            'services.gemini.model' => 'gemini-test-model',
            'services.gemini.base_url' => 'https://generativelanguage.googleapis.com/v1beta',
        ]);
        Http::fakeSequence()
            ->push(['error' => 'temporary'], 503)
            ->push(['error' => 'temporary'], 503)
            ->push(['error' => 'temporary'], 503);

        $this->assertNull(app(GeminiClient::class)->respond('Tìm sofa', []));
        Http::assertSentCount(2);
    }

    public function test_connection_timeout_retries_once_then_returns_fallback_without_logging_private_data(): void
    {
        Log::spy();
        config([
            'services.gemini.api_key' => 'test-secret-key',
            'services.gemini.model' => 'gemini-test-model',
            'services.gemini.base_url' => 'https://generativelanguage.googleapis.com/v1beta',
        ]);
        Http::fakeSequence()
            ->pushFailedConnection('Connection timed out')
            ->pushFailedConnection('Connection timed out');

        $this->assertNull(app(GeminiClient::class)->respond('email private@example.test tìm sofa', []));

        Http::assertSentCount(2);
        Log::shouldHaveReceived('warning')->once()->withArgs(function (string $message, array $context): bool {
            return $message === 'Gemini chatbot request failed.'
                && ! str_contains(json_encode($context), 'test-secret-key')
                && ! str_contains(json_encode($context), 'private@example.test');
        });
    }

    public function test_sensitive_personal_order_questions_are_not_sent_to_provider(): void
    {
        Http::fake();
        config([
            'services.gemini.api_key' => 'test-secret-key',
            'services.gemini.model' => 'gemini-test-model',
            'services.gemini.base_url' => 'https://generativelanguage.googleapis.com/v1beta',
        ]);

        $this->assertNull(app(GeminiClient::class)->respond('Tra cứu đơn hàng ORD-123', []));
        Http::assertNothingSent();
    }
}
