<?php

namespace Tests\Unit\Services;

use App\Services\ChatbotService;
use App\Services\GeminiClient;
use PHPUnit\Framework\TestCase;

class ChatbotConversationContextUnitTest extends TestCase
{
    public function test_budget_follow_up_continues_a_product_recommendation(): void
    {
        $chatbot = new ChatbotService(new GeminiClient);

        $answer = $chatbot->respond('khoảng 30 triệu', collect(['Tôi muốn tìm bàn ghế ăn']));

        $this->assertStringContainsString('phòng nào', $answer['response']);
        $this->assertStringNotContainsString('chỉ hỗ trợ tư vấn', $answer['response']);
    }

    public function test_material_follow_up_continues_a_product_recommendation(): void
    {
        $chatbot = new ChatbotService(new GeminiClient);

        $answer = $chatbot->respond('Ưu tiên gỗ tự nhiên', collect([
            'Tôi muốn tìm bàn ghế ăn',
            'Ngân sách khoảng 30 triệu',
        ]));

        $this->assertStringContainsString('phòng nào', $answer['response']);
        $this->assertStringNotContainsString('chỉ hỗ trợ tư vấn', $answer['response']);
    }

    public function test_explicit_off_topic_question_is_still_rejected_during_a_shop_chat(): void
    {
        $chatbot = new ChatbotService(new GeminiClient);

        $answer = $chatbot->respond('Hôm nay là ngày mấy?', collect(['Tôi muốn tìm bàn ghế ăn']));

        $this->assertStringContainsString('chỉ hỗ trợ tư vấn', $answer['response']);
        $this->assertArrayNotHasKey('products', $answer);
    }
}
