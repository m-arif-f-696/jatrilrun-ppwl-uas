<?php

namespace App\Services\Notification;

use App\Models\Notification;

interface PushSender
{
    /**
     * @param  array<int, string>  $tokens
     * @return array{sent: int, invalid_tokens: array<int, string>, transient_failures: int}
     */
    public function send(Notification $notification, array $tokens): array;
}
