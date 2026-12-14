<?php

namespace Tests\Feature\Chat;

use App\Models\Category;
use App\Models\ChatConversation;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class ChatWebhookTest extends TestCase
{
    use DatabaseTransactions;

    public function test_webhook_persists_only_database_verified_product_cards_in_message_metadata(): void
    {
        $product = $this->createProduct();
        ProductImage::query()->create([
            'product_id' => $product->id,
            'path' => 'products/sofa-main.webp',
            'alt_text' => 'Sofa phòng khách',
            'sort_order' => 0,
            'is_primary' => true,
        ]);

        config([
            'services.gemini.api_key' => 'test-secret-key',
            'services.gemini.model' => 'gemini-test-model',
            'services.gemini.base_url' => 'https://generativelanguage.googleapis.com/v1beta',
        ]);
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response($this->providerResponse([
                'response' => 'Mình tìm thấy sofa trong danh mục.',
                'product_ids' => [$product->id, 999999],
                'suggested_questions' => ['Có màu khác không?'],
            ])),
        ]);

        $sessionId = (string) Str::uuid();
        $response = $this->postJson(route('chat.webhook'), [
            'sessionId' => $sessionId,
            'message' => 'Tư vấn sofa cho phòng khách',
            'context' => ['url' => url('/catalog')],
            'preferences' => [
                'room_type' => 'Phòng khách',
                'product_type' => 'Sofa',
                'budget_max' => 20000000,
                'material' => 'Vải',
                'style' => 'Hiện đại',
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('response', 'Mình tìm thấy sofa trong danh mục.')
            ->assertJsonCount(1, 'products')
            ->assertJsonPath('products.0.id', $product->id)
            ->assertJsonPath('products.0.name', $product->name)
            ->assertJsonPath('products.0.imageUrl', '/storage/products/sofa-main.webp')
            ->assertJsonPath('products.0.url', '/product/'.$product->slug)
            ->assertJsonPath('suggestedQuestions.0', 'Có màu khác không?')
            ->assertJsonMissing(['apiKey' => 'test-secret-key']);

        $conversation = ChatConversation::query()->where('session_id', $sessionId)->firstOrFail();
        $assistantMessage = $conversation->messages()->where('sender', 'assistant')->firstOrFail();
        $this->assertEquals([$response->json('products.0')], $assistantMessage->metadata['products']);
        $this->assertSame(['Có màu khác không?'], $assistantMessage->metadata['suggestedQuestions']);
        $this->assertSame('/catalog', $conversation->page_url);

        Http::assertSent(function (Request $request) use ($product): bool {
            $input = json_decode($request->data()['input'], true);
            $candidateIds = array_column($input['verified_products'], 'id');

            return in_array($product->id, $candidateIds, true)
                && ! in_array(999999, $candidateIds, true)
                && $request->hasHeader('x-goog-api-key', 'test-secret-key');
        });
    }

    public function test_webhook_continues_short_follow_up_using_saved_conversation_context(): void
    {
        config(['services.gemini.api_key' => null]);
        Http::fake();
        $sessionId = (string) Str::uuid();

        $this->postJson(route('chat.webhook'), [
            'sessionId' => $sessionId,
            'message' => 'Tôi muốn tìm bàn ghế ăn',
        ])->assertOk()->assertJsonPath('response', 'Bạn dự kiến ngân sách khoảng bao nhiêu để mình lọc đúng tầm giá?');

        $this->postJson(route('chat.webhook'), [
            'sessionId' => $sessionId,
            'message' => 'khoảng 30 triệu',
        ])->assertOk()
            ->assertJsonPath('response', 'Bạn định đặt sản phẩm ở phòng nào, và không gian khoảng bao nhiêu m²?')
            ->assertJsonMissingPath('products');

        $conversation = ChatConversation::query()->where('session_id', $sessionId)->firstOrFail();
        $this->assertSame(4, $conversation->messages()->count());
        $this->assertSame('khoảng 30 triệu', $conversation->messages()->where('sender', 'user')->latest('id')->value('content'));
        Http::assertNothingSent();
    }

    public function test_webhook_validates_input_and_rejects_a_session_owned_by_another_user(): void
    {
        $this->postJson(route('chat.webhook'), [
            'sessionId' => (string) Str::uuid(),
            'message' => '',
        ])->assertUnprocessable()->assertJsonValidationErrors('message');

        $this->postJson(route('chat.webhook'), [
            'sessionId' => (string) Str::uuid(),
            'message' => 'Tìm sofa',
            'preferences' => [
                'budget_min' => 30000000,
                'budget_max' => 10000000,
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors('preferences.budget_max');

        $owner = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $conversation = ChatConversation::query()->create([
            'session_id' => (string) Str::uuid(),
            'user_id' => $owner->id,
            'page_url' => '/catalog',
            'last_message_at' => now(),
        ]);

        $this->postJson(route('chat.webhook'), [
            'sessionId' => $conversation->session_id,
            'message' => 'Tìm sofa',
        ])->assertStatus(409);
    }

    public function test_webhook_rate_limit_rejects_requests_after_thirty_per_minute(): void
    {
        for ($request = 1; $request <= 30; $request++) {
            $this->postJson(route('chat.webhook'), [
                'sessionId' => (string) Str::uuid(),
                'message' => '',
            ])->assertUnprocessable();
        }

        $this->postJson(route('chat.webhook'), [
            'sessionId' => (string) Str::uuid(),
            'message' => '',
        ])->assertTooManyRequests();
    }

    private function createProduct(): Product
    {
        $category = Category::query()->create([
            'name' => 'Sofa Chat Test '.bin2hex(random_bytes(3)),
            'slug' => 'sofa-chat-'.bin2hex(random_bytes(4)),
            'is_active' => true,
        ]);

        return Product::query()->create([
            'category_id' => $category->id,
            'sku' => 'CHAT-'.strtoupper(bin2hex(random_bytes(4))),
            'name' => 'Sofa vải test',
            'slug' => 'sofa-vai-test-'.bin2hex(random_bytes(4)),
            'price' => 12000000,
            'discount_percent' => 0,
            'stock' => 5,
            'material' => 'Vải',
            'dimensions' => '200x90x80 cm',
            'color' => 'Be',
            'warranty_period' => '12 tháng',
            'is_active' => true,
        ]);
    }

    /** @param array{response:string, product_ids:array<int>, suggested_questions:array<int, string>} $content */
    private function providerResponse(array $content): array
    {
        return [
            'status' => 'completed',
            'steps' => [[
                'type' => 'model_output',
                'content' => [[
                    'type' => 'text',
                    'text' => json_encode($content, JSON_UNESCAPED_UNICODE),
                ]],
            ]],
        ];
    }
}
