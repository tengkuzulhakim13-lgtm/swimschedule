<?php

namespace App\Services\Messaging;

use Illuminate\Support\Facades\Cache;

/**
 * The local dev inbox: the newest messages, kept in the cache for a few minutes
 * (config swimschedule.dev_inbox_minutes) and shown at /dev/messages. Never logged.
 */
class DevInbox
{
    private const KEY = 'dev-inbox.messages';

    private const LIMIT = 50;

    public function push(string $chatId, string $text): void
    {
        $messages = [['chat_id' => $chatId, 'text' => $text, 'sent_at' => now()->toIso8601String()], ...$this->messages()];

        Cache::put(self::KEY, array_slice($messages, 0, self::LIMIT), now()->addMinutes(config('swimschedule.dev_inbox_minutes')));
    }

    /** @return list<array{chat_id: string, text: string, sent_at: string}> newest first */
    public function messages(): array
    {
        return Cache::get(self::KEY, []);
    }
}
