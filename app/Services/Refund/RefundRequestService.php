<?php

namespace App\Services\Refund;

use App\Enums\NotificationType;
use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Enums\RegistrationAction;
use App\Enums\RegistrationStatus;
use App\Enums\TransactionDirection;
use App\Enums\TransactionType;
use App\Models\RefundRequest;
use App\Models\Registration;
use App\Models\Transaction;
use App\Models\User;
use App\Services\FileUploadService;
use App\Services\Notification\DomainNotifier;
use App\Services\Registration\RegistrationLogService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class RefundRequestService
{
    public function __construct(
        private RegistrationLogService $registrationLogService,
        private FileUploadService $fileUploadService,
        private DomainNotifier $domainNotifier
    ) {}

    public function create(User $runner, array $data): RefundRequest
    {
        return DB::transaction(function () use ($runner, $data): RefundRequest {
            $registration = Registration::query()
                ->with(['event', 'categoryChangeRequests'])
                ->lockForUpdate()
                ->find($data['registration_id']);
            if (! $registration || $registration->runner_id !== $runner->id) {
                throw $this->error('Registrasi tidak ditemukan.', 404);
            }
            if ($registration->status === RegistrationStatus::CANCELLED) {
                throw $this->error('Registrasi sudah dibatalkan.', 409);
            }
            if ($registration->categoryChangeRequests->contains(fn ($request) => $request->status?->value === 'PENDING')) {
                throw $this->error('Masih ada perubahan kategori yang aktif.', 409);
            }
            if (RefundRequest::query()->where('registration_id', $registration->id)
                ->where('status', RefundStatus::PENDING->value)->exists()) {
                throw $this->error('Sudah ada refund request yang menunggu keputusan.', 409);
            }

            $balance = $this->balance($registration->id);
            if ($balance <= 0) {
                throw $this->error('Registrasi belum memiliki pembayaran yang lunas.', 409);
            }
            $percentage = (float) $registration->event->refund_percentage;
            $refund = RefundRequest::create([
                'registration_id' => $registration->id,
                'reason' => $data['reason'] ?? null,
                'refund_terms' => $registration->event->refund_terms,
                'refund_percentage' => $percentage,
                'refund_amount' => $balance * $percentage / 100,
                'no_rekening' => $data['no_rekening'],
                'provider' => $data['provider'],
                'requested_at' => now(),
                'status' => RefundStatus::PENDING->value,
            ]);

            $this->registrationLogService->log(
                $registration->id,
                RegistrationAction::REFUND_REQUESTED,
                $runner->id,
                notes: $data['reason'] ?? null
            );

            $this->domainNotifier->refundRequested($refund);

            return $refund;
        });
    }

    public function list(User $user, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = $this->listQuery($user, $filters)
            ->addSelect([
                'refund_requests.*',
                // Total dana peserta yang sudah dibayar (pemasukan - pengeluaran, transaksi disetujui).
                'paid_amount' => Transaction::query()
                    ->selectRaw('COALESCE(SUM(CASE WHEN direction = ? THEN amount ELSE -amount END), 0)', [TransactionDirection::IN->value])
                    ->whereColumn('transactions.registration_id', 'refund_requests.registration_id')
                    ->where('payment_status', PaymentStatus::APPROVED->value),
            ])
            ->with([
                'registration.runner:id,name,email',
                'registration.event:id,name',
                'registration.category:id,category_type_id',
                'registration.category.categoryType:id,name',
                'reviewer',
            ])
            ->latest('requested_at');

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));
    }

    /**
     * Jumlah refund request per status, mengikuti filter lain (search, event) kecuali status.
     *
     * @param  array<string, mixed>  $filters
     * @return array{pending: int, approved: int, rejected: int, refunded: int}
     */
    public function counts(User $user, array $filters = []): array
    {
        $counts = $this->listQuery($user, $filters)
            ->select('status', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return [
            'pending' => (int) ($counts[RefundStatus::PENDING->value] ?? 0),
            'approved' => (int) ($counts[RefundStatus::APPROVED->value] ?? 0),
            'rejected' => (int) ($counts[RefundStatus::REJECTED->value] ?? 0),
            'refunded' => (int) ($counts[RefundStatus::REFUNDED->value] ?? 0),
        ];
    }

    /**
     * Query dasar daftar refund: batasan akses per role + filter search dan event_id.
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<RefundRequest>
     */
    private function listQuery(User $user, array $filters): Builder
    {
        $query = RefundRequest::query();
        if ($user->hasRole('runner')) {
            $query->whereHas('registration', fn ($registrationQuery) => $registrationQuery
                ->where('runner_id', $user->id));
        } elseif ($user->hasRole('admin')) {
            $query->whereHas('registration.event.admins', fn ($adminQuery) => $adminQuery
                ->where('admin_id', $user->id));
        } elseif (! $user->hasRole('superadmin')) {
            throw $this->error('Akses refund tidak diizinkan.', 403);
        }

        if (! empty($filters['event_id'])) {
            $query->whereHas('registration', fn ($registrationQuery) => $registrationQuery
                ->where('event_id', $filters['event_id']));
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function (Builder $searchQuery) use ($search): void {
                $searchQuery
                    ->whereHas('registration.runner', fn (Builder $runnerQuery) => $runnerQuery
                        ->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('registration.event', fn (Builder $eventQuery) => $eventQuery
                        ->where('name', 'like', "%{$search}%"));
            });
        }

        return $query;
    }

    public function get(string $id, User $user): RefundRequest
    {
        $refund = RefundRequest::query()->with(['registration.event', 'reviewer'])->find($id);
        if (! $refund || ($user->hasRole('runner') && $refund->registration->runner_id !== $user->id)) {
            throw $this->error('Refund request tidak ditemukan.', 404);
        }

        $this->domainNotifier->refundReviewed($refund, match ($refund->status) {
            RefundStatus::APPROVED => NotificationType::REFUND_APPROVED,
            RefundStatus::REJECTED => NotificationType::REFUND_REJECTED,
            RefundStatus::REFUNDED => NotificationType::REFUND_TRANSFERRED,
            default => NotificationType::REFUND_REJECTED,
        }, $reason);

        return $refund;
    }

    public function review(string $id, User $admin, string $status, ?string $reason, ?string $proofPath, ?float $refundAmount = null): RefundRequest
    {
        $permanentProofPath = null;
        try {
            $refund = DB::transaction(function () use ($id, $admin, $status, $reason, $proofPath, $refundAmount, &$permanentProofPath): RefundRequest {
                $refund = RefundRequest::query()->with(['registration.event'])->lockForUpdate()->find($id);
                if (! $refund) {
                    throw $this->error('Refund request tidak ditemukan.', 404);
                }
                $nextStatus = RefundStatus::from($status);
                if ($refund->status === RefundStatus::REFUNDED
                    || ($nextStatus === RefundStatus::REFUNDED && $refund->status !== RefundStatus::APPROVED)
                    || ($refund->status !== RefundStatus::PENDING && $nextStatus !== RefundStatus::REFUNDED)) {
                    throw $this->error('Transisi status refund tidak valid.', 409);
                }

                // Nominal refund boleh disesuaikan admin saat menyetujui, tetapi tidak melebihi dana yang sudah dibayar.
                if ($nextStatus === RefundStatus::APPROVED && $refundAmount !== null) {
                    if ($refundAmount > $this->balance($refund->registration_id)) {
                        throw $this->error('Nominal refund melebihi total pembayaran peserta.', 422);
                    }
                    $refund->refund_amount = round($refundAmount, 2);
                }

                if ($nextStatus === RefundStatus::REFUNDED) {
                    if ($proofPath === null) {
                        throw $this->error('Bukti transfer refund wajib diisi.', 422);
                    }
                    $permanentProofPath = $this->fileUploadService->moveToPermanent($proofPath, 'refund-proofs');
                    Transaction::create([
                        'registration_id' => $refund->registration_id,
                        'refund_request_id' => $refund->id,
                        'transaction_type' => TransactionType::REFUND->value,
                        'direction' => TransactionDirection::OUT->value,
                        'amount' => $refund->refund_amount,
                        'payment_status' => PaymentStatus::APPROVED->value,
                        'proof_path' => $permanentProofPath,
                        'verified_by' => $admin->id,
                        'verified_at' => now(),
                    ]);
                    $refund->registration->update(['status' => RegistrationStatus::CANCELLED->value]);
                    $action = RegistrationAction::REFUNDED;
                } elseif ($nextStatus === RefundStatus::APPROVED) {
                    $action = RegistrationAction::REFUND_APPROVED;
                } else {
                    $action = RegistrationAction::REFUND_REJECTED;
                }

                $refund->update([
                    'status' => $nextStatus->value,
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => now(),
                    'rejection_reason' => $reason,
                    'refunded_at' => $nextStatus === RefundStatus::REFUNDED ? now() : $refund->refunded_at,
                    'proof_path' => $permanentProofPath,
                ]);
                $this->registrationLogService->log($refund->registration_id, $action, $admin->id, notes: $reason);

                return $refund->fresh(['registration', 'transaction']);
            });

            return $refund;
        } catch (\Throwable $exception) {
            if ($permanentProofPath !== null) {
                $this->fileUploadService->deleteFile($permanentProofPath);
            }
            throw $exception;
        }
    }

    private function balance(string $registrationId): float
    {
        return (float) Transaction::query()
            ->where('registration_id', $registrationId)
            ->where('payment_status', PaymentStatus::APPROVED->value)
            ->selectRaw('COALESCE(SUM(CASE WHEN direction = ? THEN amount ELSE -amount END), 0) as balance', [
                TransactionDirection::IN->value,
            ])
            ->value('balance');
    }

    private function error(string $message, int $status): HttpResponseException
    {
        return new HttpResponseException(response()->json(['message' => $message], $status));
    }
}
