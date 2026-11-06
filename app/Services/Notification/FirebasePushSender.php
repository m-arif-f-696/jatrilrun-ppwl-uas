<?php

namespace App\Services\Notification;

use App\Models\Notification;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Laravel\Firebase\Facades\Firebase;
use Throwable;

class FirebasePushSender implements PushSender
{
    public function send(Notification $notification, array $tokens): array
    {
        try {
            $report = Firebase::messaging()->sendMulticast(
                CloudMessage::new()
                    ->withNotification([
                        'title' => $notification->title,
                        'body' => $notification->message,
                    ])
                    ->withData([
                        'related_type' => (string) ($notification->related_type ?? ''),
                        'related_id' => (string) ($notification->related_id ?? ''),
                        'notification_id' => (string) $notification->id,
                    ]),
                $tokens
            );

            return [
                'sent' => count($report->validTokens()),
                'invalid_tokens' => array_values(array_unique([
                    ...$report->invalidTokens(),
                    ...$report->unknownTokens(),
                ])),
                'transient_failures' => max(0, count($report->failures())
                    - count($report->invalidTokens())
                    - count($report->unknownTokens())),
            ];
        } catch (Throwable $exception) {
            Log::warning('Firebase push notification failed', [
                'notification_id' => $notification->id,
                'error' => $exception->getMessage(),
            ]);

            return [
                'sent' => 0,
                'invalid_tokens' => [],
                'transient_failures' => count($tokens),
            ];
        }
    }
}
