<?php

namespace App\Services\Registration;

use App\Enums\CategoryChangeStatus;
use App\Enums\CategoryChangeType;
use App\Enums\NotificationType;
use App\Enums\RegistrationAction;
use App\Enums\RegistrationStatus;
use App\Models\Category;
use App\Models\CategoryChangeRequest;
use App\Models\Registration;
use App\Models\Ticket;
use App\Models\User;
use App\Services\FileUploadService;
use App\Services\Notification\DomainNotifier;
use App\Services\Transaction\TransactionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class CategoryChangeService
{
    public function __construct(
        private RegistrationLogService $registrationLogService,
        private TransactionService $transactionService,
        private DomainNotifier $domainNotifier,
        private CategoryQuotaService $categoryQuotaService,
        private FileUploadService $fileUploadService
    ) {}

    public function create(
        string $registrationId,
        User $runner,
        string $toCategoryId,
        ?string $reason = null
    ): CategoryChangeRequest {
        return DB::transaction(function () use ($registrationId, $runner, $toCategoryId, $reason): CategoryChangeRequest {
            $registration = Registration::query()
                ->with(['category.categoryType', 'event'])
                ->lockForUpdate()
                ->find($registrationId);

            if (! $registration || $registration->runner_id !== $runner->id) {
                throw $this->error('Registrasi tidak ditemukan.', 404);
            }

            if ($registration->status !== RegistrationStatus::VERIFIED) {
                throw $this->error('Registrasi belum memenuhi syarat untuk ganti kategori.', 409);
            }
            $this->assertRegistrationCanChangeCategory($registration);

            $activeRequest = CategoryChangeRequest::query()
                ->where('registration_id', $registration->id)
                ->where('status', CategoryChangeStatus::PENDING->value)
                ->exists();
            if ($activeRequest) {
                throw $this->error('Masih ada change request aktif.', 409);
            }

            $target = Category::query()
                ->with('categoryType')
                ->lockForUpdate()
                ->find($toCategoryId);
            if (! $target || $target->event_id !== $registration->event_id) {
                throw $this->error('Kategori tujuan tidak ditemukan.', 404);
            }
            if ($target->id === $registration->category_id) {
                throw $this->error('Kategori tujuan harus berbeda.', 422);
            }
            if (! $this->categoryQuotaService->hasCapacity($target->id, (int) $target->max_participant)) {
                throw $this->error('Kuota kategori tujuan sudah penuh.', 409);
            }

            $fromDistance = (float) $registration->category->categoryType->distance_km;
            $toDistance = (float) $target->categoryType->distance_km;
            if ($fromDistance === $toDistance) {
                throw $this->error('Kategori dengan jarak yang sama tidak dapat dipilih.', 422);
            }

            $type = $toDistance > $fromDistance
                ? CategoryChangeType::UPGRADE
                : CategoryChangeType::DOWNGRADE;
            $reservedUntil = now()->addHours(config('duration.slot_reserved_duration'));
            $request = CategoryChangeRequest::create([
                'registration_id' => $registration->id,
                'type' => $type->value,
                'from_category_id' => $registration->category_id,
                'to_category_id' => $target->id,
                'status' => CategoryChangeStatus::PENDING->value,
                'price_difference' => (float) $target->price - (float) $registration->category->price,
                'target_slot_reserved_until' => $reservedUntil,
                'reason' => $reason,
            ]);

            $this->registrationLogService->log(
                $registration->id,
                RegistrationAction::CATEGORY_CHANGE_REQUESTED,
                $runner->id,
                $registration->category_id,
                $target->id,
                $reason,
                $request->id
            );

            return $request->fresh(['fromCategory', 'toCategory']);
        });
    }

    public function list(User $admin, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = $this->listQuery($admin, $filters)
            ->with([
                'registration.runner:id,name,email,phone_number,avatar',
                'registration.event:id,name',
                'fromCategory.categoryType',
                'toCategory.categoryType',
                'reviewer',
            ]);

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->latest()->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));
    }

    /**
     * Jumlah permintaan per status, mengikuti filter lain (type, search, event, registrasi) kecuali status.
     *
     * @param  array<string, mixed>  $filters
     * @return array{pending: int, approved: int, rejected: int}
     */
    public function counts(User $admin, array $filters = []): array
    {
        $counts = $this->listQuery($admin, $filters)
            ->select('status', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return [
            'pending' => (int) ($counts[CategoryChangeStatus::PENDING->value] ?? 0),
            'approved' => (int) ($counts[CategoryChangeStatus::APPROVED->value] ?? 0),
            'rejected' => (int) ($counts[CategoryChangeStatus::REJECTED->value] ?? 0),
        ];
    }

    /**
     * Query dasar daftar permintaan: batasan admin event + filter type, search, event_id, registration_id.
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<CategoryChangeRequest>
     */
    private function listQuery(User $admin, array $filters): Builder
    {
        $query = CategoryChangeRequest::query()
            ->when($admin->hasRole('admin'), fn ($builder) => $builder
                ->whereHas('registration.event.admins', fn ($adminQuery) => $adminQuery
                    ->where('admin_id', $admin->id)));

        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        foreach (['event_id', 'registration_id'] as $field) {
            if (! empty($filters[$field])) {
                $query->whereHas('registration', fn ($registrationQuery) => $registrationQuery
                    ->where($field === 'event_id' ? 'event_id' : 'id', $filters[$field]));
            }
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function (Builder $searchQuery) use ($search): void {
                $searchQuery
                    ->whereHas('registration.runner', fn (Builder $runnerQuery) => $runnerQuery
                        ->whereLike('name', "%{$search}%"))
                    ->orWhereHas('registration.event', fn (Builder $eventQuery) => $eventQuery
                        ->whereLike('name', "%{$search}%"));
            });
        }

        return $query;
    }

    public function detail(string $requestId, string $eventId): CategoryChangeRequest
    {
        $request = CategoryChangeRequest::query()
            ->with([
                'registration.runner',
                'registration.category.categoryType',
                'registration.event',
                'fromCategory.categoryType',
                'toCategory.categoryType',
                'reviewer',
            ])
            ->whereKey($requestId)
            ->whereHas('registration', fn (Builder $query) => $query->where('event_id', $eventId))
            ->first();

        if (! $request) {
            throw $this->error('Change request tidak ditemukan.', 404);
        }

        return $request;
    }

    public function review(
        string $requestId,
        User $admin,
        CategoryChangeStatus $status,
        ?string $reason = null,
        ?float $amount = null,
        ?string $proofPath = null
    ): CategoryChangeRequest {
        $permanentProofPath = null;

        try {
            $request = DB::transaction(function () use ($requestId, $admin, $status, $reason, $amount, $proofPath, &$permanentProofPath): CategoryChangeRequest {
                $request = CategoryChangeRequest::query()
                    ->with(['registration.category', 'registration.event', 'toCategory'])
                    ->lockForUpdate()
                    ->find($requestId);
                if (! $request || ! $request->registration) {
                    throw $this->error('Change request tidak ditemukan.', 404);
                }
                if ($request->status !== CategoryChangeStatus::PENDING) {
                    throw $this->error('Change request sudah direview.', 409);
                }

                if ($status === CategoryChangeStatus::APPROVED) {
                    $registration = Registration::query()
                        ->with('event')
                        ->lockForUpdate()
                        ->find($request->registration_id);
                    $request->setRelation('registration', $registration);

                    if ($registration->status !== RegistrationStatus::VERIFIED) {
                        throw $this->error('Registrasi belum memenuhi syarat untuk ganti kategori.', 409);
                    }
                    $this->assertRegistrationCanChangeCategory($registration);

                    $target = Category::query()->lockForUpdate()->findOrFail($request->to_category_id);
                    // Reservasi sudah habis: kapasitas kategori tujuan harus dicek ulang.
                    if (($request->target_slot_reserved_until === null || $request->target_slot_reserved_until->isPast())
                        && ! $this->categoryQuotaService->hasCapacity($target->id, (int) $target->max_participant)) {
                        throw $this->error('Kuota kategori tujuan sudah penuh.', 409);
                    }

                    if ($amount !== null) {
                        $request->price_difference = $request->type === CategoryChangeType::UPGRADE
                            ? abs($amount)
                            : -abs($amount);
                    }

                    if ($request->type === CategoryChangeType::DOWNGRADE && $proofPath === null) {
                        throw $this->error('Bukti transfer pengembalian dana wajib diisi untuk downgrade.', 422);
                    }
                    if ($request->type === CategoryChangeType::DOWNGRADE) {
                        $permanentProofPath = $this->fileUploadService->moveToPermanent($proofPath, 'refund-proofs', 'private');
                    }

                    $registration->update(['category_id' => $request->to_category_id]);
                    $this->transactionService->createTransactionForCategoryChange($request, $admin, $permanentProofPath);
                    if ($request->type === CategoryChangeType::UPGRADE) {
                        $registration->update([
                            'status' => RegistrationStatus::WAITING_PAYMENT->value,
                            'slot_reserved_until' => now()->addHours((int) config('duration.slot_reserved_duration')),
                        ]);
                    }
                    $action = RegistrationAction::CATEGORY_CHANGE_APPROVED;
                } else {
                    $action = RegistrationAction::CATEGORY_CHANGE_REJECTED;
                }

                $request->update([
                    'status' => $status->value,
                    'price_difference' => $request->price_difference,
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => now(),
                    'reason' => $reason ?: $request->reason,
                ]);
                $this->registrationLogService->log(
                    $request->registration_id,
                    $action,
                    $admin->id,
                    $request->from_category_id,
                    $request->to_category_id,
                    $reason,
                    $request->id
                );

                return $request->fresh(['registration', 'fromCategory', 'toCategory']);
            });
        } catch (\Throwable $exception) {
            if ($permanentProofPath !== null) {
                $this->fileUploadService->deleteFile($permanentProofPath, 'private');
            }

            throw $exception;
        }

        $this->domainNotifier->categoryChangeReviewed(
            $request->registration,
            $status === CategoryChangeStatus::APPROVED
                ? NotificationType::CHANGE_REQUEST_APPROVED
                : NotificationType::CHANGE_REQUEST_REJECTED,
            $request->id,
            $reason
        );

        return $request;
    }

    /**
     * Ganti kategori hanya sebelum start_date event dan sebelum runner check-in.
     */
    private function assertRegistrationCanChangeCategory(Registration $registration): void
    {
        $event = $registration->event;

        if ($event?->status === 'cancelled') {
            throw $this->error('Event telah dibatalkan.', 409);
        }
        if ($event?->start_date === null || $event->start_date->isPast()) {
            throw $this->error('Perubahan kategori hanya dapat dilakukan sebelum event dimulai.', 409);
        }
        if (Ticket::query()->where('registration_id', $registration->id)->whereNotNull('checked_in')->exists()) {
            throw $this->error('Peserta sudah check-in, kategori tidak dapat diubah.', 409);
        }
    }

    private function error(string $message, int $status): HttpResponseException
    {
        return new HttpResponseException(response()->json(['message' => $message], $status));
    }
}
