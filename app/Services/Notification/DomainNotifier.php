<?php

namespace App\Services\Notification;

use App\Enums\NotificationRelatedType;
use App\Enums\NotificationType;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\RefundRequest;
use App\Models\Registration;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DomainNotifier
{
    public function __construct(private NotificationService $notifications) {}

    public function paymentSubmitted(Transaction $transaction): void
    {
        $transaction->loadMissing('registration.runner', 'registration.event', 'registration.category');
        $registration = $transaction->registration;
        if (! $registration) {
            return;
        }

        $this->afterCommit(function () use ($transaction, $registration): void {
            $message = NotificationMessage::for(NotificationType::PAYMENT_SUBMITTED, [
                'runner' => $registration->runner?->name ?? 'Runner',
                'event' => $registration->event?->name ?? 'event',
                'category' => $registration->category?->name ?? 'kategori',
            ]);
            foreach ($this->adminRecipients($registration->event, null) as $admin) {
                $this->send($admin->id, $message, NotificationType::PAYMENT_SUBMITTED, NotificationRelatedType::TRANSACTION, $transaction->id, 'payment.submitted:'.$transaction->id);
            }
        });
    }

    public function paymentReviewed(Transaction $transaction, NotificationType $type, ?string $reason = null): void
    {
        $transaction->loadMissing('registration.runner', 'registration.event');
        $this->afterCommit(function () use ($transaction, $type, $reason): void {
            $registration = $transaction->registration;
            if (! $registration?->runner_id) {
                return;
            }
            $message = NotificationMessage::for($type, [
                'event' => $registration->event?->name ?? 'event',
                'reason' => $reason,
            ]);
            $this->send($registration->runner_id, $message, $type, NotificationRelatedType::TRANSACTION, $transaction->id, 'payment.reviewed:'.$transaction->id);
        });
    }

    public function transactionExpired(Transaction $transaction): void
    {
        $transaction->loadMissing('registration.event');
        $this->afterCommit(function () use ($transaction): void {
            if (! $transaction->registration?->runner_id) {
                return;
            }
            $message = NotificationMessage::for(NotificationType::TRANSACTION_EXPIRED, [
                'event' => $transaction->registration->event?->name ?? 'event',
            ]);
            $this->send($transaction->registration->runner_id, $message, NotificationType::TRANSACTION_EXPIRED, NotificationRelatedType::TRANSACTION, $transaction->id, 'transaction.expired:'.$transaction->id);
        });
    }

    public function refundRequested(RefundRequest $refund): void
    {
        $refund->loadMissing('registration.runner', 'registration.event');
        $this->afterCommit(function () use ($refund): void {
            $message = NotificationMessage::for(NotificationType::REFUND_REQUESTED, [
                'runner' => $refund->registration->runner?->name ?? 'Runner',
                'event' => $refund->registration->event?->name ?? 'event',
                'amount' => $refund->refund_amount,
            ]);
            foreach ($this->adminRecipients($refund->registration->event, null) as $admin) {
                $this->send($admin->id, $message, NotificationType::REFUND_REQUESTED, NotificationRelatedType::REFUND_REQUEST, $refund->id, 'refund.requested:'.$refund->id);
            }
        });
    }

    public function refundReviewed(RefundRequest $refund, NotificationType $type, ?string $reason = null): void
    {
        $refund->loadMissing('registration.runner', 'registration.event');
        $this->afterCommit(function () use ($refund, $type, $reason): void {
            $message = NotificationMessage::for($type, [
                'event' => $refund->registration->event?->name ?? 'event',
                'reason' => $reason,
            ]);
            $this->send($refund->registration->runner_id, $message, $type, NotificationRelatedType::REFUND_REQUEST, $refund->id, 'refund.reviewed:'.$refund->id.':'.$refund->status->value);
        });
    }

    public function categoryChangeReviewed(Registration $registration, NotificationType $type, string $requestId, ?string $reason = null): void
    {
        $registration->loadMissing('event');
        $this->afterCommit(function () use ($registration, $type, $requestId, $reason): void {
            $message = NotificationMessage::for($type, [
                'event' => $registration->event?->name ?? 'event',
                'reason' => $reason,
            ]);
            $this->send($registration->runner_id, $message, $type, NotificationRelatedType::CATEGORY_CHANGE_REQUEST, $requestId, 'change_request.reviewed:'.$requestId);
        });
    }

    public function eventReminder(Registration $registration): void
    {
        $registration->loadMissing('runner', 'event');
        $message = NotificationMessage::for(NotificationType::EVENT_REMINDER, [
            'event' => $registration->event?->name ?? 'event',
            'start' => $registration->event?->start_date?->timezone(config('app.timezone'))->format('d-m-Y H:i'),
            'location' => $registration->event?->start_location ?? 'lokasi yang ditentukan panitia',
            'bib' => $registration->bib_number,
        ]);
        $this->send($registration->runner_id, $message, NotificationType::EVENT_REMINDER, NotificationRelatedType::REGISTRATION, $registration->id, 'event.reminder:'.$registration->id);
    }

    public function eventCancelled(Event $event): void
    {
        $this->afterCommit(function () use ($event): void {
            $message = NotificationMessage::for(NotificationType::EVENT_CANCELLED, [
                'event' => $event->name ?? 'event',
            ]);

            Registration::query()
                ->where('event_id', $event->id)
                ->whereNotIn('status', [
                    RegistrationStatus::CANCELLED->value,
                    RegistrationStatus::REJECTED->value,
                    RegistrationStatus::EXPIRED->value,
                ])
                ->select('runner_id')
                ->distinct()
                ->orderBy('runner_id')
                ->chunk(100, function ($registrations) use ($event, $message): void {
                    foreach ($registrations as $registration) {
                        $this->send(
                            $registration->runner_id,
                            $message,
                            NotificationType::EVENT_CANCELLED,
                            NotificationRelatedType::EVENT,
                            $event->id,
                            'event.cancelled:'.$event->id
                        );
                    }
                });
        });
    }

    private function send(string $userId, array $message, NotificationType $type, NotificationRelatedType $relatedType, string $relatedId, string $dedupeKey): void
    {
        try {
            $this->notifications->send($userId, $message['title'], $message['message'], config('notifications.types.'.$type->value, ['in_app']), null, $relatedType->value, $relatedId, $type, $dedupeKey);
        } catch (\Throwable $exception) {
            Log::error('Domain notification failed', ['type' => $type->value, 'related_id' => $relatedId, 'error' => $exception->getMessage()]);
        }
    }

    private function afterCommit(callable $callback): void
    {
        DB::afterCommit(function () use ($callback): void {
            try {
                $callback();
            } catch (\Throwable $exception) {
                Log::error('Domain notification callback failed', ['error' => $exception->getMessage()]);
            }
        });
    }

    private function adminRecipients(?Event $event, ?string $actorId): array
    {
        if (! $event) {
            return [];
        }

        $admins = $event->admins()
            ->where('permission', 'EDIT')
            ->with('admin')
            ->get()
            ->pluck('admin')
            ->filter(fn ($admin) => $admin && $admin->id !== $actorId)
            ->keyBy('id');

        if ($event->organizer) {
            $owner = $event->organizer->admins()->with('admin')->first()?->admin;
            if ($owner && $owner->id !== $actorId) {
                $admins->put($owner->id, $owner);
            }
        }

        return $admins->values()->all();
    }
}
