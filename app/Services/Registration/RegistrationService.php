<?php

namespace App\Services\Registration;

use App\Enums\CategoryChangeStatus;
use App\Enums\RegistrationAction;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Event;
use App\Models\EventAdmin;
use App\Models\Registration;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Event\CategoryService;
use App\Services\Transaction\TransactionService;
use DB;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

class RegistrationService
{
    private RegistrationLogService $registrationLogService;

    private TransactionService $transactionService;

    private CategoryService $categoryService;

    public function __construct(
        RegistrationLogService $registrationLogService,
        TransactionService $transactionService,
        CategoryService $categoryService
    ) {
        $this->registrationLogService = $registrationLogService;
        $this->transactionService = $transactionService;
        $this->categoryService = $categoryService;
    }

    // use for admin to get all registration list in event, and for user to get their own registration list
    /**
     * @param  array<string, mixed>  $filters  status, category_id, search
     */
    public function getRegistrationList(User $user, ?string $eventId, ?int $page, ?int $perPage = 10, array $filters = []): LengthAwarePaginator
    {
        $query = $this->registrationListQuery($user, $eventId, $filters)
            ->with([
                'runner:id,name,email',
                'category:id,event_id,category_type_id,price',
                'category.categoryType:id,name',
                'event:id,name,start_date,end_date,banner_image',
                'ticket:id,registration_id,checked_in',
            ]);

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query
            ->orderBy('created_at', 'desc')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * Jumlah registrasi per status, mengikuti filter lain (kategori, pencarian) kecuali status.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, int>
     */
    public function getRegistrationCounts(User $user, ?string $eventId, array $filters = []): array
    {
        $counts = $this->registrationListQuery($user, $eventId, $filters)
            ->select('status', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $result = ['total' => (int) $counts->sum()];
        foreach (RegistrationStatus::cases() as $status) {
            $result[strtolower($status->value)] = (int) ($counts[$status->value] ?? 0);
        }

        return $result;
    }

    /**
     * Query dasar daftar registrasi: akses per role + filter event, kategori, dan pencarian.
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<Registration>
     */
    private function registrationListQuery(User $user, ?string $eventId, array $filters): Builder
    {
        $query = Registration::query();

        if ($user->role === UserRole::Admin->value || $user->role === UserRole::SuperAdmin->value) {
            if ($eventId === null) {
                throw new HttpResponseException(response()->json([
                    'message' => 'Parameter event_id wajib diisi.',
                ], 422));
            }

            // Admin hanya boleh melihat peserta event yang dia kelola; superadmin semua event.
            if ($user->role === UserRole::Admin->value
                && ! EventAdmin::query()->where('event_id', $eventId)->where('admin_id', $user->id)->exists()) {
                throw new HttpResponseException(response()->json([
                    'message' => 'Admin tidak memiliki akses ke event ini.',
                ], 403));
            }

            $query->where('event_id', $eventId);
        } elseif ($user->role === UserRole::Runner->value) {
            $query->where('runner_id', $user->id)
                ->when($eventId, fn (Builder $builder) => $builder->where('event_id', $eventId));
        } else {
            throw new HttpResponseException(response()->json([
                'message' => 'Registrasi tidak ditemukan.',
            ], 404));
        }

        if (! empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function (Builder $searchQuery) use ($search): void {
                $searchQuery->where('bib_number', 'like', "%{$search}%")
                    ->orWhereHas('runner', fn (Builder $runnerQuery) => $runnerQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%"));
            });
        }

        return $query;
    }

    public function createRegistration(User $runner, string $eventId, string $categoryId): Registration
    {
        Log::info('RegistrationService: Create registration', [
            'runner_id' => $runner->id,
            'event_id' => $eventId,
            'category_id' => $categoryId,
        ]);

        /*
        alur registratiion
        1. dapatkan harga kategori dan max kategori dari category service
        2. check kuota kategori dengan mengjitung semua registrasi yang sudah verified dan menambahkan 1 untuk registrasi baru, jika melebihi max kategori maka throw exception
        3. check apakah runner sudah pernah registrasi di event ini, jika sudah maka throw exception
        4. buat registrasi baru dengan status waiting payment
        5. buat transaction baru untuk registrasi ini dengan amount sesuai harga kategori (harga kategori + (3 digit dari distance event * 1000) jika ada, tapi ini bisa dilakukan di event listener ketika status registrasi berubah menjadi verified)
        6. (opsional) kurangi atau sync kolom quota kategori di tabel categories, tapi ini bisa dilakukan di event listener ketika status registrasi berubah menjadi verified
        */

        try {
            return $this->createRegistrationInTransaction($runner, $eventId, $categoryId);
        } catch (QueryException $exception) {
            // Request paralel dari runner yang sama melanggar unique (runner_id, event_id).
            if ($exception->getCode() === '23000') {
                throw new HttpResponseException(response([
                    'message' => 'Pelari sudah terdaftar di event ini.',
                ], 400));
            }

            throw $exception;
        }
    }

    private function createRegistrationInTransaction(User $runner, string $eventId, string $categoryId): Registration
    {
        return DB::transaction(function () use ($runner, $eventId, $categoryId) {
            $this->assertEventAcceptsRegistration($eventId);

            // Kunci baris kategori agar pengecekan kuota → insert tidak balapan antar request.
            Category::query()->whereKey($categoryId)->lockForUpdate()->value('id');

            // get category price, max_quota from category service
            $category = $this->categoryService->getCategoryById($categoryId);
            $categoryMaxQuota = $category->max_participant;

            // check if category quota is full
            if ($this->getQuotaFromCategory($categoryId) + 1 > $categoryMaxQuota) {
                Log::warning('Category quota is full', [
                    'category_id' => $categoryId,
                    'current_quota' => $this->getQuotaFromCategory($categoryId),
                    'max_quota' => $categoryMaxQuota,
                ]);
                throw new HttpResponseException(response([
                    'message' => 'Kuota kategori sudah penuh.',
                ], 400));
            }

            // check if runner already registered in this event
            $existingRegistration = Registration::where('runner_id', $runner->id)
                ->where('event_id', $eventId)
                ->first();

            $reusableStatuses = [
                RegistrationStatus::EXPIRED,
                RegistrationStatus::REJECTED,
            ];

            if ($existingRegistration && ! in_array($existingRegistration->status, $reusableStatuses, true)) {
                Log::warning('Runner already registered in this event', [
                    'runner_id' => $runner->id,
                    'event_id' => $eventId,
                ]);
                throw new HttpResponseException(response([
                    'message' => 'Pelari sudah terdaftar di event ini.',
                ], 400));
            }

            $slotReservedUntil = now()->addHours((int) config('duration.slot_reserved_duration'));

            if ($existingRegistration) {
                // Pendaftaran lama sudah tidak aktif: pakai ulang barisnya (unique runner+event) sebagai pendaftaran baru.
                $existingRegistration->ticket()->delete();
                $existingRegistration->update([
                    'category_id' => $categoryId,
                    'bib_number' => null,
                    'status' => RegistrationStatus::WAITING_PAYMENT->value,
                    'slot_reserved_until' => $slotReservedUntil,
                ]);
                $registration = $existingRegistration;
            } else {
                $registration = Registration::create([
                    'runner_id' => $runner->id,
                    'event_id' => $eventId,
                    'category_id' => $categoryId,
                    'slot_reserved_until' => $slotReservedUntil,
                ]);
            }

            // create transaction for this registration
            $basePrice = $category->price ?? 0;

            // Kode unik 1-999 per transaksi agar nominal transfer tiap peserta berbeda dan mudah dicocokkan.
            $finalPrice = $basePrice > 0
                ? $basePrice + $this->generateUniquePaymentCode($basePrice)
                : 0;

            $transaction = $this->transactionService->createTransactionForRegistration(
                $registration->id,
                $finalPrice
            );

            Log::info('Transaction created for registration', [
                'transaction_id' => $transaction->id,
                'registration_id' => $registration->id,
                'amount' => $category->price,
            ]);

            $this->registrationLogService->log(
                $registration->id,
                RegistrationAction::EDITED,
                $runner->id,
                null,
                $categoryId,
                'Registrasi dibuat oleh pelari dengan ID: '.$runner->id);

            Log::info('Registration created', [
                'registration_id' => $registration->id,
                'runner_id' => $runner->id,
                'event_id' => $eventId,
                'category_id' => $categoryId,
            ]);

            return $registration;
        });
    }

    /**
     * Event harus published dan berada dalam jendela pendaftaran.
     */
    private function assertEventAcceptsRegistration(string $eventId): void
    {
        $event = Event::query()->find($eventId);

        $message = match ($event?->registration_phase) {
            'open' => null,
            'not_open' => $event->status === 'published' ? 'Pendaftaran belum dibuka.' : 'Event tidak menerima pendaftaran.',
            default => 'Pendaftaran sudah ditutup.',
        };

        if ($message !== null) {
            throw new HttpResponseException(response()->json(['message' => $message], 422));
        }
    }

    /**
     * Cari kode unik (1-999) yang belum dipakai transaksi PENDING lain dengan nominal yang sama.
     */
    private function generateUniquePaymentCode(int|float $basePrice): int
    {
        $code = random_int(1, 999);

        for ($attempt = 0; $attempt < 50; $attempt++) {
            $isTaken = Transaction::query()
                ->where('payment_status', 'PENDING')
                ->where('direction', 'IN')
                ->where('amount', $basePrice + $code)
                ->exists();

            if (! $isTaken) {
                return $code;
            }

            $code = $code % 999 + 1;
        }

        return $code;
    }

    public function getQuotaFromCategory(string $categoryId): int
    {
        /**
         * Menghitung kuota terpakai:
         * 1. Status VERIFIED atau WAITING_CONFIRMATION (kuota sudah terkunci/lunas)
         * 2. Status WAITING_PAYMENT dengan batas waktu slot (slot_reserved_until) yang masih berlaku
         */
        return Registration::query()
            ->where('category_id', $categoryId)
            ->where(function (Builder $query): void {
                $query->whereIn('status', [
                    RegistrationStatus::VERIFIED->value,
                    RegistrationStatus::WAITING_CONFIRMATION->value,
                ])->orWhere(function (Builder $waitingQuery): void {
                    $waitingQuery->where('status', RegistrationStatus::WAITING_PAYMENT->value)
                        ->where('slot_reserved_until', '>', now());
                });
            })
            ->count();
    }

    public function getRegistration(string $registrationId, User $user): Registration
    {
        $registration = Registration::query()
            ->with([
                // runner.runner = profil peserta (gender, tanggal lahir, golongan darah, identitas) + kontak darurat.
                'runner.runner.emergencyContacts',
                'event',
                'category.categoryType',
                'ticket:id,registration_id,checked_in,checked_by,created_at',
                'logs' => fn ($query) => $query->latest(),
                'categoryChangeRequests' => fn ($query) => $query
                    ->where('status', CategoryChangeStatus::PENDING->value)
                    ->latest(),
            ])
            ->find($registrationId);

        if (! $registration || ! $this->canViewRegistration($registration, $user)) {
            throw new HttpResponseException(response()->json([
                'message' => 'Registrasi tidak ditemukan.',
            ], 404));
        }

        return $registration;
    }

    public function updateRegistration(string $registrationId, User $admin, array $data): Registration
    {
        $registration = Registration::query()
            ->with('event')
            ->find($registrationId);

        if (! $registration) {
            throw new HttpResponseException(response()->json([
                'message' => 'Registrasi tidak ditemukan.',
            ], 404));
        }

        if (array_key_exists('status', $data)) {
            $data['status'] = RegistrationStatus::tryFrom($data['status'])?->value;
            if ($data['status'] === null) {
                throw new HttpResponseException(response()->json([
                    'message' => 'Status registrasi tidak valid.',
                ], 422));
            }
        }

        try {
            DB::transaction(fn () => $registration->update($data));
        } catch (QueryException $exception) {
            if ($exception->getCode() === '23000') {
                throw new HttpResponseException(response()->json([
                    'message' => 'Nomor bib sudah digunakan pada event ini.',
                ], 409));
            }

            throw $exception;
        }

        $this->registrationLogService->log(
            $registration->id,
            RegistrationAction::REGISTERED,
            $admin->id,
            notes: 'Registrasi diperbarui oleh admin.'
        );

        return $registration->fresh(['event', 'category']);
    }

    public function checkIn(string $registrationId, User $admin, ?string $token = null): Registration
    {
        $registration = Registration::query()
            ->with(['event', 'ticket'])
            ->find($registrationId);

        if (! $registration) {
            throw new HttpResponseException(response()->json([
                'message' => 'Registrasi tidak ditemukan.',
            ], 404));
        }

        if ($registration->status !== RegistrationStatus::VERIFIED) {
            throw new HttpResponseException(response()->json([
                'message' => 'Registrasi belum diverifikasi.',
            ], 409));
        }

        if (! $registration->ticket || ($token !== null && ! hash_equals($registration->ticket->token, $token))) {
            throw new HttpResponseException(response()->json([
                'message' => 'Token tiket tidak valid.',
            ], 422));
        }

        if ($registration->ticket->checked_in !== null) {
            throw new HttpResponseException(response()->json([
                'message' => 'Tiket sudah digunakan untuk check-in.',
            ], 409));
        }

        $registration->ticket->update([
            'checked_in' => now(),
            'checked_by' => $admin->id,
        ]);
        $this->registrationLogService->log(
            $registration->id,
            RegistrationAction::CHECKED_IN,
            $admin->id,
            notes: 'Runner berhasil check-in.'
        );

        return $registration->fresh(['event', 'category', 'runner', 'ticket']);
    }

    public function getTicket(string $registrationId, User $runner): array
    {
        $registration = Registration::query()
            ->with(['event', 'category', 'runner', 'ticket'])
            ->where('id', $registrationId)
            ->where('runner_id', $runner->id)
            ->first();

        if (! $registration) {
            throw new HttpResponseException(response()->json([
                'message' => 'Registrasi tidak ditemukan.',
            ], 404));
        }

        if ($registration->status !== RegistrationStatus::VERIFIED
            || $registration->bib_number === null
            || $registration->ticket === null) {
            throw new HttpResponseException(response()->json([
                'message' => 'Tiket belum tersedia.',
            ], 409));
        }

        return [
            'registration_id' => $registration->id,
            'bib_number' => $registration->bib_number,
            'token' => $registration->ticket->token,
            'runner_name' => $registration->runner->name,
            'category_name' => $registration->category->categoryType?->name,
            'event_name' => $registration->event->name,
        ];
    }

    private function canViewRegistration(Registration $registration, User $user): bool
    {
        return $user->hasRole(UserRole::SuperAdmin->value)
            || ($user->hasRole(UserRole::Runner->value) && $registration->runner_id === $user->id)
            || $user->hasRole(UserRole::Admin->value);
    }
}
