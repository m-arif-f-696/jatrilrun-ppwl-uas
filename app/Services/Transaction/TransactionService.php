<?php

namespace App\Services\Transaction;

use App\Enums\EventRole;
use App\Enums\NotificationType;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationAction;
use App\Enums\RegistrationStatus;
use App\Enums\TransactionDirection;
use App\Enums\TransactionType;
use App\Jobs\IssueRegistrationTicket;
use App\Models\CategoryChangeRequest;
use App\Models\Transaction;
use App\Models\User;
use App\Services\FileUploadService;
use App\Services\Notification\DomainNotifier;
use App\Services\Registration\BibNumberService;
use App\Services\Registration\CategoryQuotaService;
use App\Services\Registration\RegistrationLogService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TransactionService
{
    public function __construct(
        private RegistrationLogService $registrationLogService,
        private FileUploadService $fileUploadService,
        private BibNumberService $bibNumberService,
        private DomainNotifier $domainNotifier,
        private CategoryQuotaService $categoryQuotaService
    ) {}

    public function createTransactionForRegistration(string $registrationId, float $amount): Transaction
    {
        Log::info('TransactionService: Create transaction for registration', [
            'registration_id' => $registrationId,
        ]);

        $transaction = Transaction::create([
            'registration_id' => $registrationId,
            'transaction_type' => TransactionType::REGISTRATION->value,
            'direction' => TransactionDirection::IN->value,
            'amount' => $amount, // Set the amount as needed
            'payment_status' => PaymentStatus::PENDING->value,
            'payment_method' => null, // Set the payment method as needed
            'expired' => now()->addHours((int) config('duration.slot_reserved_duration')),
        ]);

        return $transaction;
    }

    /**
     * Transaksi registrasi kategori gratis: langsung APPROVED tanpa pembayaran.
     */
    public function createApprovedFreeTransaction(string $registrationId): Transaction
    {
        return Transaction::create([
            'registration_id' => $registrationId,
            'transaction_type' => TransactionType::REGISTRATION->value,
            'direction' => TransactionDirection::IN->value,
            'amount' => 0,
            'payment_status' => PaymentStatus::APPROVED->value,
            'verified_at' => now(),
            'notes' => 'Kategori gratis, tidak memerlukan pembayaran.',
        ]);
    }

    public function createUpgradeTransactionForCategoryChange(CategoryChangeRequest $categoryChangeRequest): Transaction
    {
        $baseAmount = abs((float) $categoryChangeRequest->price_difference);
        $amount = $baseAmount > 0
            ? $baseAmount + $this->generateUniquePaymentCode($baseAmount)
            : 0;

        return Transaction::create([
            'registration_id' => $categoryChangeRequest->registration_id,
            'category_change_request_id' => $categoryChangeRequest->id,
            'transaction_type' => TransactionType::CATEGORY_CHANGE->value,
            'direction' => TransactionDirection::IN->value,
            'amount' => $amount,
            'payment_status' => PaymentStatus::PENDING->value,
            'expired' => now()->addHours((int) config('duration.slot_reserved_duration')),
            'notes' => 'Pembayaran upgrade kategori.',
        ]);
    }

    /**
     * Cari kode unik (1-999) yang belum dipakai transaksi PENDING lain dengan nominal yang sama.
     */
    public function generateUniquePaymentCode(int|float $basePrice): int
    {
        $code = random_int(1, 999);

        for ($attempt = 0; $attempt < 50; $attempt++) {
            $isTaken = Transaction::query()
                ->where('payment_status', PaymentStatus::PENDING->value)
                ->where('direction', TransactionDirection::IN->value)
                ->where('amount', $basePrice + $code)
                ->exists();

            if (! $isTaken) {
                return $code;
            }

            $code = $code % 999 + 1;
        }

        return $code;
    }

    public function expirePendingTransactions(): int
    {
        $expiredCount = 0;
        $expirationTime = now();
        Log::info('TransactionService: Starting expired transaction synchronization', [
            'checked_at' => $expirationTime->toIso8601String(),
        ]);

        Transaction::query()
            ->where('payment_status', PaymentStatus::PENDING->value)
            ->where(function (Builder $query) use ($expirationTime): void {
                $query->where('expired', '<=', $expirationTime)
                    ->orWhereHas('registration', function (Builder $registrationQuery) use ($expirationTime): void {
                        $registrationQuery
                            ->where('status', RegistrationStatus::WAITING_PAYMENT->value)
                            ->where('slot_reserved_until', '<=', $expirationTime);
                    });
            })
            ->chunkById(100, function (Collection $transactions) use (&$expiredCount): void {
                foreach ($transactions as $transaction) {
                    $didExpire = DB::transaction(function () use ($transaction): bool {
                        $lockedTransaction = Transaction::query()
                            ->with('registration')
                            ->lockForUpdate()
                            ->find($transaction->id);

                        if (! $lockedTransaction
                            || $lockedTransaction->payment_status !== PaymentStatus::PENDING
                            || ! $lockedTransaction->registration
                            || $lockedTransaction->registration->status !== RegistrationStatus::WAITING_PAYMENT) {
                            return false;
                        }

                        if (! ($lockedTransaction->expired?->isPast()
                            || $lockedTransaction->registration->slot_reserved_until?->isPast())) {
                            return false;
                        }

                        $lockedTransaction->update([
                            'payment_status' => PaymentStatus::EXPIRED->value,
                        ]);
                        if ($this->isUpgradePayment($lockedTransaction)) {
                            $upgradeCategoryId = $lockedTransaction->registration->category_id;
                            $this->revertFailedUpgrade($lockedTransaction);
                            $this->categoryQuotaService->syncQuota($upgradeCategoryId);
                            $this->categoryQuotaService->syncQuota($lockedTransaction->registration->fresh()->category_id);
                        } else {
                            $lockedTransaction->registration->update([
                                'status' => RegistrationStatus::EXPIRED->value,
                            ]);
                            $this->categoryQuotaService->syncQuota($lockedTransaction->registration->category_id);
                        }
                        Log::warning('TransactionService: Transaction and registration expired', [
                            'transaction_id' => $lockedTransaction->id,
                            'registration_id' => $lockedTransaction->registration_id,
                        ]);
                        $this->domainNotifier->transactionExpired($lockedTransaction);

                        return true;
                    });

                    if ($didExpire) {
                        $expiredCount++;
                    }
                }
            });

        Log::info('TransactionService: Finished expired transaction synchronization', [
            'expired_count' => $expiredCount,
        ]);

        return $expiredCount;
    }

    /**
     * @return array{
     *     transactions: LengthAwarePaginator,
     *     counts: array{pending: int, approved: int, rejected: int}
     * }
     */
    public function getTransactionList(
        User $user,
        int $page = 1,
        int $perPage = 10,
        ?string $paymentStatus = null,
        ?string $search = null,
        ?string $paymentMethod = null
    ): array {
        $query = $this->visibleTransactionQuery($user, $search);

        $counts = (clone $query)
            ->select('payment_status', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('payment_status')
            ->pluck('aggregate', 'payment_status');

        $transactions = (clone $query)
            ->with([
                'registration:id,runner_id,event_id,category_id,status',
                'registration.runner:id,name',
                'registration.event:id,name',
                'registration.category:id,category_type_id',
                'registration.category.categoryType:id,name',
            ])
            ->latest('created_at')
            ->latest('id');

        if ($paymentStatus !== null) {
            $transactions->where('payment_status', $paymentStatus);
        }

        if ($paymentMethod !== null) {
            $transactions->where('payment_method', $paymentMethod);
        }

        return [
            'transactions' => $transactions->paginate($perPage, ['*'], 'page', $page),
            'counts' => [
                'pending' => (int) ($counts[PaymentStatus::PENDING->value] ?? 0),
                'approved' => (int) ($counts[PaymentStatus::APPROVED->value] ?? 0),
                'rejected' => (int) ($counts[PaymentStatus::REJECTED->value] ?? 0),
            ],
        ];
    }

    private function visibleTransactionQuery(User $user, ?string $search = null): Builder
    {
        $query = Transaction::query();

        if ($user->hasRole('runner')) {
            $query->whereHas('registration', fn (Builder $registrationQuery) => $registrationQuery
                ->where('runner_id', $user->id));
        } elseif ($user->hasRole('admin')) {
            // Admin hanya bisa melihat transaksi untuk event yang dia kelola edit dan leader
            $query->whereHas('registration.event', fn (Builder $eventQuery) => $eventQuery
                ->whereHas('admins', fn (Builder $adminQuery) => $adminQuery->where('admin_id', $user->id)->whereIn('permission', [EventRole::Edit->value, EventRole::Leader->value])));
        } elseif (! $user->hasRole('superadmin')) {
            throw new HttpResponseException(response()->json([
                'message' => 'Akses transaksi tidak diizinkan.',
            ], 403));
        }

        if ($search !== null && $search !== '') {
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

    public function getTransaction(string $transactionId, User $user): Transaction
    {
        $transaction = Transaction::query()
            ->with([
                'registration:id,runner_id,event_id,category_id,bib_number,status',
                'registration.runner:id,name',
                'registration.event:id,name',
                'registration.category:id,category_type_id',
                'registration.category.categoryType:id,name',
            ])
            ->find($transactionId);

        if (! $transaction) {
            throw new HttpResponseException(response()->json([
                'message' => 'Transaksi tidak ditemukan.',
            ], 404));
        }

        if ($user->hasRole('runner') && $transaction->registration?->runner_id !== $user->id) {
            throw new HttpResponseException(response()->json([
                'message' => 'Transaksi tidak ditemukan.',
            ], 404));
        }

        if (! $user->hasRole('runner')
            && ! $user->hasRole('admin')
            && ! $user->hasRole('superadmin')) {
            throw new HttpResponseException(response()->json([
                'message' => 'Akses transaksi tidak diizinkan.',
            ], 403));
        }

        return $transaction;
    }

    public function processTransaction(
        string $transactionId,
        User $runner,
        string $paymentMethod,
        string $proofPath
    ): Transaction {
        $permanentProofPath = null;

        try {
            $transaction = DB::transaction(function () use ($transactionId, $runner, $paymentMethod, $proofPath, &$permanentProofPath): Transaction {
                $transaction = Transaction::query()
                    ->with('registration')
                    ->lockForUpdate()
                    ->find($transactionId);

                if (! $transaction || $transaction->registration?->runner_id !== $runner->id) {
                    throw new HttpResponseException(response()->json([
                        'message' => 'Transaksi tidak ditemukan.',
                    ], 404));
                }

                $registration = $transaction->registration;

                if ($transaction->payment_status === PaymentStatus::PENDING
                    && $registration->status === RegistrationStatus::WAITING_PAYMENT
                    && ($transaction->expired?->isPast() || $registration->slot_reserved_until?->isPast())) {
                    Log::warning('TransactionService: Payment transaction expired while submitting payment', [
                        'transaction_id' => $transaction->id,
                        'registration_id' => $registration->id,
                        'transaction_expired_at' => $transaction->expired?->toIso8601String(),
                        'slot_reserved_until' => $registration->slot_reserved_until?->toIso8601String(),
                    ]);

                    $transaction->update(['payment_status' => PaymentStatus::EXPIRED->value]);
                    if ($this->isUpgradePayment($transaction)) {
                        $upgradeCategoryId = $registration->category_id;
                        $this->revertFailedUpgrade($transaction);
                        $this->categoryQuotaService->syncQuota($upgradeCategoryId);
                        $this->categoryQuotaService->syncQuota($registration->fresh()->category_id);
                    } else {
                        $registration->update(['status' => RegistrationStatus::EXPIRED->value]);
                        $this->categoryQuotaService->syncQuota($registration->category_id);
                    }

                    return $transaction->fresh('registration');
                }

                if ($transaction->payment_status !== PaymentStatus::PENDING
                    || $registration->status !== RegistrationStatus::WAITING_PAYMENT) {
                    throw new HttpResponseException(response()->json([
                        'message' => 'Transaksi tidak dapat diproses pada status saat ini.',
                    ], 422));
                }

                $permanentProofPath = $this->fileUploadService->moveToPermanent(
                    $proofPath,
                    'payment-proofs',
                    'private'
                );

                $transaction->update([
                    'payment_method' => $paymentMethod,
                    'proof_path' => $permanentProofPath,
                ]);
                $registration->update([
                    'status' => RegistrationStatus::WAITING_CONFIRMATION->value,
                ]);

                $this->registrationLogService->log(
                    $registration->id,
                    RegistrationAction::PAYMENT_SUBMITTED,
                    $runner->id,
                    notes: 'Bukti pembayaran dikirim oleh pelari.'
                );

                return $transaction->fresh('registration');
            });

            if ($transaction->payment_status === PaymentStatus::EXPIRED) {
                $this->domainNotifier->transactionExpired($transaction);
                Log::warning('TransactionService: Payment submission rejected because transaction expired', [
                    'transaction_id' => $transaction->id,
                    'registration_id' => $transaction->registration_id,
                ]);

                throw new HttpResponseException(response()->json([
                    'message' => 'Batas waktu pembayaran telah berakhir.',
                ], 422));
            }

            $this->domainNotifier->paymentSubmitted($transaction);

            return $transaction;
        } catch (\Throwable $exception) {
            if ($permanentProofPath !== null) {
                $this->fileUploadService->deleteFile($permanentProofPath, 'private');
            }

            throw $exception;
        }
    }

    public function approvePayment(string $transactionId, User $admin, ?string $notes = null): Transaction
    {
        return $this->reviewPayment($transactionId, $admin, PaymentStatus::APPROVED, $notes);
    }

    public function rejectPayment(string $transactionId, User $admin, ?string $notes = null): Transaction
    {
        return $this->reviewPayment($transactionId, $admin, PaymentStatus::REJECTED, $notes);
    }

    private function reviewPayment(
        string $transactionId,
        User $admin,
        PaymentStatus $paymentStatus,
        ?string $notes
    ): Transaction {
        $transaction = DB::transaction(function () use ($transactionId, $admin, $paymentStatus, $notes): Transaction {
            $transaction = Transaction::query()
                ->with('registration')
                ->lockForUpdate()
                ->find($transactionId);

            if (! $transaction) {
                throw new HttpResponseException(response()->json([
                    'message' => 'Transaksi tidak ditemukan.',
                ], 404));
            }

            // Pembayaran yang sudah dikirim (WAITING_CONFIRMATION) tidak kedaluwarsa; admin tetap bisa mereview.
            if ($transaction->payment_status !== PaymentStatus::PENDING
                || $transaction->registration?->status !== RegistrationStatus::WAITING_CONFIRMATION) {
                throw new HttpResponseException(response()->json([
                    'message' => 'Pembayaran tidak dapat direview pada status saat ini.',
                ], 422));
            }

            $transaction->update([
                'payment_status' => $paymentStatus->value,
                'verified_by' => $admin->id,
                'verified_at' => now(),
                'notes' => $notes,
            ]);

            $registrationStatus = $paymentStatus === PaymentStatus::APPROVED
                ? RegistrationStatus::VERIFIED
                : RegistrationStatus::REJECTED;
            $registrationAction = $paymentStatus === PaymentStatus::APPROVED
                ? RegistrationAction::PAYMENT_VERIFIED
                : RegistrationAction::PAYMENT_REJECTED;

            $isUpgradePayment = $this->isUpgradePayment($transaction);

            if ($paymentStatus === PaymentStatus::REJECTED && $isUpgradePayment) {
                $upgradeCategoryId = $transaction->registration->category_id;
                $this->revertFailedUpgrade($transaction);
                $this->categoryQuotaService->syncQuota($upgradeCategoryId);
                $this->categoryQuotaService->syncQuota($transaction->registration->fresh()->category_id);
            } else {
                $transaction->registration->update([
                    'status' => $registrationStatus->value,
                    'slot_reserved_until' => $isUpgradePayment ? null : $transaction->registration->slot_reserved_until,
                ]);
                $this->categoryQuotaService->syncQuota($transaction->registration->category_id);
            }
            if ($paymentStatus === PaymentStatus::APPROVED) {
                $this->bibNumberService->assign($transaction->registration, force: $isUpgradePayment);
            }

            $this->registrationLogService->log(
                $transaction->registration->id,
                $registrationAction,
                $admin->id,
                notes: $notes
            );

            return $transaction->fresh('registration');
        });

        $this->domainNotifier->paymentReviewed(
            $transaction,
            $paymentStatus === PaymentStatus::APPROVED
                ? NotificationType::PAYMENT_VERIFIED
                : NotificationType::PAYMENT_REJECTED,
            $notes
        );

        if ($paymentStatus === PaymentStatus::APPROVED) {
            IssueRegistrationTicket::dispatch($transaction->registration_id)->afterCommit();
        }

        return $transaction;
    }

    private function isUpgradePayment(Transaction $transaction): bool
    {
        return $transaction->transaction_type === TransactionType::CATEGORY_CHANGE
            && $transaction->direction === TransactionDirection::IN
            && $transaction->category_change_request_id !== null;
    }

    /**
     * Pembayaran upgrade gagal/ditolak/expired: kembalikan kategori asal, status VERIFIED, dan tiket awal.
     * Riwayat transaksi sebelumnya tidak dihapus.
     */
    private function revertFailedUpgrade(Transaction $transaction): void
    {
        $changeRequest = CategoryChangeRequest::query()->find($transaction->category_change_request_id);

        $transaction->registration->update([
            'category_id' => $changeRequest?->from_category_id ?? $transaction->registration->category_id,
            'status' => RegistrationStatus::VERIFIED->value,
            'slot_reserved_until' => null,
        ]);
    }
}
