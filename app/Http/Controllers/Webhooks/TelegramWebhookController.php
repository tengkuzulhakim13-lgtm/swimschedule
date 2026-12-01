<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Services\Telegram\TelegramUpdateHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * POST /webhooks/telegram, the only inbound endpoint. The secret header is checked first by
 * the telegram.secret middleware. The body is Telegram's update, read defensively by the
 * handler (no Form Request: unknown updates are ignored, not refused). A verified request
 * always gets 200 so Telegram does not retry.
 */
class TelegramWebhookController extends Controller
{
    public function __invoke(Request $request, TelegramUpdateHandler $handler): JsonResponse
    {
        $handler->handle($request->json()->all());

        return response()->json(['ok' => true]);
    }
}
