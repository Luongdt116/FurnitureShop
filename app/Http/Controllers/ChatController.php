<?php

namespace App\Http\Controllers;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Services\ChatbotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ChatController extends Controller
{
    public function webhook(Request $request, ChatbotService $chatbot): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['nullable', 'string', 'max:2000'],
            'sessionId' => ['required', 'uuid'],
            'timestamp' => ['nullable', 'date'],
            'context.url' => ['nullable', 'string', 'max:2048'],
            'preferences' => ['sometimes', 'array:room_type,product_type,budget_min,budget_max,material,color,style,dimensions,notes'],
            'preferences.room_type' => ['nullable', Rule::in(['Phòng khách', 'Phòng ngủ', 'Phòng ăn', 'Phòng bếp'])],
            'preferences.product_type' => ['nullable', Rule::in(['Sofa', 'Giường', 'Bàn ăn', 'Tủ', 'Đèn', 'Ghế'])],
            'preferences.budget_min' => ['nullable', 'integer', 'min:0', 'max:500000000'],
            'preferences.budget_max' => ['nullable', 'integer', 'min:0', 'max:500000000'],
            'preferences.material' => ['nullable', Rule::in(['Gỗ sồi', 'Gỗ tự nhiên', 'Gỗ óc chó', 'Vải', 'Da', 'Kim loại', 'Mây tre'])],
            'preferences.color' => ['nullable', 'string', 'max:100'],
            'preferences.style' => ['nullable', Rule::in(['Hiện đại', 'Tối giản', 'Bắc Âu', 'Japandi'])],
            'preferences.dimensions' => ['nullable', 'string', 'max:150'],
            'preferences.notes' => ['nullable', 'string', 'max:500'],
        ]);

        $message = trim((string) ($validated['message'] ?? ''));
        if ($message === '') {
            if (empty(array_filter($validated['preferences'] ?? [], fn ($value) => $value !== null && $value !== ''))) {
                throw ValidationException::withMessages([
                    'message' => 'Hãy nhập câu hỏi hoặc chọn ít nhất một tiêu chí tìm sản phẩm.',
                ]);
            }

            $message = 'Tư vấn sản phẩm theo các tiêu chí đã chọn.';
        }

        $preferences = $validated['preferences'] ?? [];
        if (isset($preferences['budget_min'], $preferences['budget_max'])
            && $preferences['budget_min'] > $preferences['budget_max']) {
            throw ValidationException::withMessages([
                'preferences.budget_max' => 'Ngân sách tối đa phải lớn hơn hoặc bằng ngân sách tối thiểu.',
            ]);
        }

        $chatContext = DB::transaction(function () use ($request, $validated, $message): array {
            $conversation = ChatConversation::query()
                ->where('session_id', $validated['sessionId'])
                ->lockForUpdate()
                ->first();

            if ($conversation && $conversation->user_id !== null
                && (int) $conversation->user_id !== (int) $request->user()?->id) {
                abort(409, 'Phiên chat này không thuộc tài khoản hiện tại.');
            }

            if (! $conversation) {
                $pageUrl = $validated['context']['url'] ?? null;
                if ($pageUrl && ! $this->isSameOriginUrl($pageUrl, $request->getSchemeAndHttpHost())) {
                    $pageUrl = null;
                } elseif ($pageUrl) {
                    $pageUrl = parse_url($pageUrl, PHP_URL_PATH) ?: '/';
                }

                $conversation = ChatConversation::create([
                    'session_id' => $validated['sessionId'],
                    'user_id' => $request->user()?->id,
                    'page_url' => $pageUrl,
                    'last_message_at' => now(),
                ]);
            } elseif ($conversation->user_id === null && $request->user()) {
                $conversation->user_id = $request->user()->id;
            }

            $history = $conversation->messages()
                ->where('sender', 'user')
                ->latest('created_at')
                ->limit(5)
                ->pluck('content')
                ->reverse()
                ->values();

            ChatMessage::create([
                'conversation_id' => $conversation->id,
                'sender' => 'user',
                'content' => $message,
                'status' => 'sent',
                'created_at' => now(),
            ]);

            $conversation->last_message_at = now();
            $conversation->save();

            return [
                'conversation' => $conversation,
                'history' => $history->all(),
            ];
        });

        // Không giữ transaction/row lock trong lúc chờ mạng từ Gemini.
        $answer = $chatbot->respond($message, collect($chatContext['history']), $preferences);

        DB::transaction(function () use ($chatContext, $answer): void {
            ChatMessage::create([
                'conversation_id' => $chatContext['conversation']->id,
                'sender' => 'assistant',
                'content' => $answer['response'],
                'status' => 'sent',
                'metadata' => [
                    'products' => $answer['products'] ?? [],
                    'suggestedQuestions' => $answer['suggestedQuestions'] ?? [],
                ],
                'created_at' => now(),
            ]);

            $chatContext['conversation']->last_message_at = now();
            $chatContext['conversation']->save();
        });

        return response()->json($answer);
    }

    private function isSameOriginUrl(string $url, string $origin): bool
    {
        $parts = parse_url($url);
        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host'])
            || ! in_array(strtolower($parts['scheme']), ['http', 'https'], true)
            || isset($parts['user'])
            || isset($parts['pass'])) {
            return false;
        }

        $urlOrigin = strtolower($parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : ''));

        return hash_equals(strtolower($origin), $urlOrigin);
    }
}
