<?php

namespace App\Http\Controllers\Api\Ai;

use App\Http\Controllers\Api\BaseApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiChatController extends BaseApiController
{
    public function chat(Request $request): JsonResponse
    {
        $user = $request->user();


        $allowedCodes = array_filter(array_map('trim', explode(',', (string) config('services.hermes.allowed_usercodes'))));

        if (! $user || (! $user->isAdmin() && ! in_array((string) $user->usercode, $allowedCodes, true))) {            return $this->errorResponse('غير مصرح لك باستخدام المساعد الذكي', 403);
        }

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'history' => ['nullable', 'array', 'max:20'],
            'history.*.role' => ['required_with:history', 'in:user,assistant'],
            'history.*.content' => ['required_with:history', 'string', 'max:4000'],
        ]);

        $messages = [[
            'role' => 'system',
            'content' => 'أنت المساعد الذكي لنظام Axionyx ERP داخل تطبيق الموبايل. '
                . 'أجب باللغة العربية وباختصار مناسب لشاشة الموبايل. '
                . 'استخدم أدوات axionyx فقط للحصول على البيانات، ولا تنفذ أي أوامر على السيرفر. '
                . 'إذا لم تكن متأكدًا من معنى السؤال أو من البيانات فقل ذلك بوضوح.',
        ]];

        foreach ($validated['history'] ?? [] as $item) {
            $messages[] = ['role' => $item['role'], 'content' => $item['content']];
        }

        $messages[] = ['role' => 'user', 'content' => $validated['message']];

        set_time_limit(150);

        try {
            $response = Http::withToken(config('services.hermes.key'))
                ->acceptJson()
                ->timeout(120)
                ->post(rtrim(config('services.hermes.url'), '/') . '/v1/chat/completions', [
                    'model' => 'hermes-agent',
                    'messages' => $messages,
                ]);
        } catch (\Throwable $e) {
            Log::error('AI chat connection failed', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return $this->errorResponse('المساعد الذكي غير متاح حاليًا، حاول مرة أخرى', 503);
        }

        if (! $response->successful()) {
            Log::error('AI chat failed', [
                'user_id' => $user->id,
                'status' => $response->status(),
                'body' => mb_substr($response->body(), 0, 500),
            ]);

            return $this->errorResponse('حدث خطأ في المساعد الذكي، حاول مرة أخرى', 502);
        }

        $answer = $response->json('choices.0.message.content');

        if (! is_string($answer) || trim($answer) === '') {
            return $this->errorResponse('لم يصل رد من المساعد الذكي، حاول مرة أخرى', 502);
        }

        Log::info('AI chat', [
            'user_id' => $user->id,
            'question' => mb_substr($validated['message'], 0, 500),
        ]);

        return $this->successResponse(['answer' => $answer]);
    }
}
