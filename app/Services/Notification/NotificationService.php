<?php

namespace App\Services\Notification;

use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Jobs\SendNotificationEmail;
use App\Jobs\SendNotificationPush;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Pagination\CursorPaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NotificationService
{
    public function send(
        User|string $recipient,
        string $title,
        string $message,
        array $channels,
        User|string|null $fromUser = null,
        ?string $relatedType = null,
        ?string $relatedId = null,
        NotificationType|string|null $type = null,
        ?string $dedupeKey = null
    ): Notification {
        $user = $recipient instanceof User
            ? $recipient
            : User::query()->find($recipient);

        if (! $user) {
            throw $this->error('Penerima notifikasi tidak ditemukan.', 404);
        }

        $sender = $fromUser instanceof User
            ? $fromUser
            : ($fromUser !== null ? User::query()->find($fromUser) : null);

        if ($fromUser !== null && ! $sender) {
            throw $this->error('Pengirim notifikasi tidak ditemukan.', 404);
        }

        $normalizedChannels = $this->normalizeChannels($channels);
        $wasExisting = false;

        try {
            $notification = DB::transaction(function () use (
                $user,
                $title,
                $message,
                $normalizedChannels,
                $sender,
                $relatedType,
                $relatedId,
                $type,
                $dedupeKey,
                &$wasExisting
            ): Notification {
                if ($dedupeKey !== null) {
                    $existing = Notification::query()
                        ->where('user_id', $user->id)
                        ->where('dedupe_key', $dedupeKey)
                        ->first();
                    if ($existing) {
                        $wasExisting = true;

                        return $existing;
                    }
                }

                $notification = Notification::create([
                    'user_id' => $user->id,
                    'from_user_id' => $sender?->id,
                    'title' => $title,
                    'message' => $message,
                    'channels' => $normalizedChannels,
                    'type' => $type instanceof NotificationType ? $type->value : $type,
                    'dedupe_key' => $dedupeKey,
                    'related_type' => $relatedType,
                    'related_id' => $relatedId,
                ]);

                foreach ($normalizedChannels as $channel) {
                    if ($channel === NotificationChannel::IN_APP->value) {
                        continue;
                    }

                    $notification->deliveries()->create([
                        'channel' => $channel,
                        'status' => NotificationStatus::PENDING->value,
                    ]);
                }

                return $notification->fresh(['user', 'fromUser']);
            });
        } catch (QueryException $exception) {
            if ($dedupeKey === null || ! str_contains($exception->getMessage(), 'dedupe')) {
                throw $exception;
            }

            $notification = Notification::query()
                ->where('user_id', $user->id)
                ->where('dedupe_key', $dedupeKey)
                ->firstOrFail();
            $wasExisting = true;
        }

        if (! $wasExisting) {
            $this->dispatchJobs($notification);
        }

        return $notification;
    }

    public function markAsRead(string $notificationId, User $user): Notification
    {
        $notification = $user->appNotifications()
            ->whereKey($notificationId)
            ->whereJsonContains('channels', NotificationChannel::IN_APP->value)
            ->first();

        if (! $notification) {
            throw $this->error('Notifikasi tidak ditemukan.', 404);
        }

        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }

        return $notification->fresh(['fromUser']);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function list(User $user, array $filters = [], int $perPage = 15): CursorPaginator
    {
        return $user->appNotifications()
            ->whereJsonContains('channels', NotificationChannel::IN_APP->value)
            ->when(array_key_exists('is_read', $filters), function ($query) use ($filters): void {
                $filters['is_read']
                    ? $query->whereNotNull('read_at')
                    : $query->whereNull('read_at');
            })
            ->with('fromUser')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->cursorPaginate($perPage, ['*'], 'cursor', $filters['cursor'] ?? null);
    }

    public function unreadCount(User $user): int
    {
        return $user->appNotifications()
            ->whereJsonContains('channels', NotificationChannel::IN_APP->value)
            ->whereNull('read_at')
            ->count();
    }

    /**
     * @param  array<int, string>  $channels
     * @return array<int, string>
     */
    private function normalizeChannels(array $channels): array
    {
        if ($channels === []) {
            throw $this->error('Channel notifikasi wajib diisi.', 422);
        }

        $values = array_map(
            fn (NotificationChannel|string $channel): string => Str::lower(
                $channel instanceof NotificationChannel ? $channel->value : $channel
            ),
            $channels
        );
        if (in_array(NotificationChannel::ALL->value, $values, true)) {
            $values = [
                NotificationChannel::EMAIL->value,
                NotificationChannel::IN_APP->value,
                NotificationChannel::PUSH->value,
            ];
        }

        $allowed = array_map(fn (NotificationChannel $channel): string => $channel->value, [
            NotificationChannel::EMAIL,
            NotificationChannel::IN_APP,
            NotificationChannel::PUSH,
        ]);

        if (count($values) !== count(array_unique($values))
            || array_diff($values, $allowed) !== []) {
            throw $this->error('Channel notifikasi tidak valid.', 422);
        }

        return array_values(array_unique($values));
    }

    private function dispatchJobs(Notification $notification): void
    {
        $queue = config('notifications.queue');
        foreach ($notification->channels as $channel) {
            if ($channel === NotificationChannel::EMAIL) {
                SendNotificationEmail::dispatch($notification->id)
                    ->onQueue($queue)
                    ->afterCommit();
            } elseif ($channel === NotificationChannel::PUSH) {
                SendNotificationPush::dispatch($notification->id)
                    ->onQueue($queue)
                    ->afterCommit();
            }
        }
    }

    private function error(string $message, int $status): HttpResponseException
    {
        return new HttpResponseException(response()->json(['message' => $message], $status));
    }
}
