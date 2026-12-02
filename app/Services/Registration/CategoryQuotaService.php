<?php

namespace App\Services\Registration;

use App\Enums\CategoryChangeStatus;
use App\Enums\CategoryChangeType;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Models\CategoryChangeRequest;
use App\Models\Registration;
use Illuminate\Database\Eloquent\Builder;

class CategoryQuotaService
{
    /**
     * Kapasitas terpakai sebuah kategori:
     * 1. Registrasi VERIFIED
     * 2. Registrasi WAITING_CONFIRMATION
     * 3. Registrasi WAITING_PAYMENT yang belum expired
     * 4. Reservasi kategori tujuan pada change request PENDING yang masih berlaku
     * 5. Reservasi kategori asal pada upgrade yang menunggu pembayaran tambahan
     *
     * Panggil di dalam DB::transaction setelah baris kategori dikunci (lockForUpdate).
     */
    public function usedQuota(string $categoryId, ?string $exceptRegistrationId = null): int
    {
        $registrations = Registration::query()
            ->where('category_id', $categoryId)
            ->when($exceptRegistrationId, fn (Builder $query) => $query->whereKeyNot($exceptRegistrationId))
            ->where(fn (Builder $query) => $this->occupiesSlot($query))
            ->count();

        $targetReservations = CategoryChangeRequest::query()
            ->where('to_category_id', $categoryId)
            ->where('status', CategoryChangeStatus::PENDING->value)
            ->where('target_slot_reserved_until', '>', now())
            ->when($exceptRegistrationId, fn (Builder $query) => $query->where('registration_id', '!=', $exceptRegistrationId))
            ->count();

        $originReservations = CategoryChangeRequest::query()
            ->where('from_category_id', $categoryId)
            ->where('type', CategoryChangeType::UPGRADE->value)
            ->where('status', CategoryChangeStatus::APPROVED->value)
            ->whereHas('transactions', fn (Builder $query) => $query
                ->where('payment_status', PaymentStatus::PENDING->value))
            ->whereHas('registration', fn (Builder $query) => $this->occupiesSlot($query))
            ->when($exceptRegistrationId, fn (Builder $query) => $query->where('registration_id', '!=', $exceptRegistrationId))
            ->count();

        return $registrations + $targetReservations + $originReservations;
    }

    public function hasCapacity(string $categoryId, int $maxParticipant, ?string $exceptRegistrationId = null): bool
    {
        return $this->usedQuota($categoryId, $exceptRegistrationId) < $maxParticipant;
    }

    /**
     * @param  Builder<Registration>  $query
     */
    private function occupiesSlot(Builder $query): void
    {
        $query->where(function (Builder $statusQuery): void {
            $statusQuery->whereIn('status', [
                RegistrationStatus::VERIFIED->value,
                RegistrationStatus::WAITING_CONFIRMATION->value,
            ])->orWhere(function (Builder $waitingQuery): void {
                $waitingQuery->where('status', RegistrationStatus::WAITING_PAYMENT->value)
                    ->where('slot_reserved_until', '>', now());
            });
        });
    }
}
