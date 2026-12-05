<?php

namespace Database\Seeders;

use App\Enums\CategoryChangeStatus;
use App\Enums\CategoryChangeType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\RaceResultStatus;
use App\Enums\RefundStatus;
use App\Enums\RegistrationAction;
use App\Enums\RegistrationStatus;
use App\Enums\TransactionDirection;
use App\Enums\TransactionType;
use Database\Seeders\Concerns\CreatesDemoAssets;
use Faker\Factory;
use Faker\Generator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RegistrationSeeder extends Seeder
{
    use CreatesDemoAssets;

    private const BANKS = ['BCA', 'BNI', 'BRI', 'Mandiri', 'GoPay', 'OVO', 'DANA'];

    private Generator $faker;

    private Carbon $now;

    /** @var array<string, array<int, array<string, mixed>>> */
    private array $buffer = [];

    /** @var array<int, string> */
    private array $adminIds = [];

    public function run(): void
    {
        $this->faker = Factory::create('id_ID');
        $this->faker->seed(2028);
        $this->now = now();

        $runnerIds = DB::table('users')->where('role', 'runner')->orderBy('email')->pluck('id', 'email')->all();
        $this->adminIds = DB::table('users')->where('role', 'admin')->orderBy('email')->pluck('id')->all();
        $demoRunnerId = $runnerIds['runner@example.com'];

        $events = DB::table('events')->where('status', '!=', 'draft')->where('slug', 'not like', 'qa-%')->orderBy('start_date')->get();

        foreach ($events as $event) {
            $this->buffer = [];
            $isDemoEvent = $event->slug === 'jatrilrun-mountain-challenge';
            $this->seedEventRegistrations($event, array_values($runnerIds), $demoRunnerId, $isDemoEvent);
            $this->flush();
        }
    }

    /**
     * @param  array<int, string>  $runnerIds
     */
    private function seedEventRegistrations(object $event, array $runnerIds, string $demoRunnerId, bool $isDemoEvent): void
    {
        $categories = DB::table('categories')
            ->join('category_types', 'category_types.id', '=', 'categories.category_type_id')
            ->where('categories.event_id', $event->id)
            ->orderBy('category_types.distance_km')
            ->get(['categories.id', 'categories.price', 'category_types.distance_km'])
            ->all();
        $start = Carbon::parse($event->start_date);
        $isPast = $start->isPast();
        $isCancelledEvent = $event->status === 'cancelled';
        $open = Carbon::parse($event->registration_open_at);
        $registrationEnd = Carbon::parse($event->registration_close_at)->min($this->now);

        $existingRunnerIds = DB::table('registrations')->where('event_id', $event->id)->pluck('runner_id')->all();
        $availableRunnerIds = array_values(array_diff($runnerIds, $existingRunnerIds));
        $count = min(count($availableRunnerIds), $isCancelledEvent ? $this->faker->numberBetween(8, 15) : $this->faker->numberBetween(14, 35));
        $selected = $this->faker->randomElements($availableRunnerIds, $count);
        if ($isDemoEvent && ! in_array($demoRunnerId, $existingRunnerIds, true)) {
            $selected = array_values(array_unique(array_merge([$demoRunnerId], $selected)));
        }

        $bibCounter = 100;
        $finishers = [];
        $adminId = $this->adminIds[0];

        foreach ($selected as $position => $runnerId) {
            $forcedDemo = $isDemoEvent && $position === 0;
            $category = $forcedDemo ? $categories[0] : $this->faker->randomElement($categories);
            $status = $forcedDemo ? RegistrationStatus::VERIFIED->value : $this->pickStatus($isPast, $isCancelledEvent);
            $createdAt = $this->randomDate($open, $registrationEnd);
            $registrationId = (string) Str::uuid();
            $verifiedAdmin = $this->faker->randomElement($this->adminIds);
            $amount = (float) $category->price;
            // Kategori gratis (Rp0) tidak melewati alur pembayaran: langsung VERIFIED dengan BIB dan tiket.
            if ($amount <= 0 && in_array($status, [
                RegistrationStatus::WAITING_PAYMENT->value, RegistrationStatus::WAITING_CONFIRMATION->value,
                RegistrationStatus::REJECTED->value, RegistrationStatus::EXPIRED->value,
            ], true)) {
                $status = RegistrationStatus::VERIFIED->value;
            }
            $method = $this->faker->randomElement(PaymentMethod::cases())->value;
            $reservedUntil = $createdAt->copy()->addDay();

            if ($status === RegistrationStatus::WAITING_PAYMENT->value || $status === RegistrationStatus::WAITING_CONFIRMATION->value) {
                $createdAt = $this->now->copy()->subHours($this->faker->numberBetween(1, 20));
                $reservedUntil = $createdAt->copy()->addDay();
            }

            // alur refund: peserta terverifikasi yang membatalkan atau mengajukan refund
            $refundStatus = null;
            if ($isCancelledEvent && $status === RegistrationStatus::CANCELLED->value) {
                $refundStatus = $this->faker->randomElement([RefundStatus::PENDING, RefundStatus::APPROVED, RefundStatus::REFUNDED])->value;
            } elseif ($status === RegistrationStatus::CANCELLED->value) {
                $refundStatus = $this->faker->randomElement([RefundStatus::APPROVED, RefundStatus::REFUNDED])->value;
            } elseif ($status === RegistrationStatus::VERIFIED->value && ! $forcedDemo && $this->faker->boolean(6)) {
                $refundStatus = $this->faker->randomElement([RefundStatus::PENDING, RefundStatus::REJECTED])->value;
            }

            $hasBib = in_array($status, [RegistrationStatus::VERIFIED->value, RegistrationStatus::CANCELLED->value], true);
            $bib = $hasBib ? ++$bibCounter : 0;

            // permintaan pindah kategori hanya untuk event yang belum berjalan
            $change = null;
            if (! $isPast && $status === RegistrationStatus::VERIFIED->value && $refundStatus === null && count($categories) > 1 && ($forcedDemo || $this->faker->boolean(14))) {
                $target = $forcedDemo
                    ? $categories[1]
                    : $this->faker->randomElement(array_values(array_filter($categories, fn ($c) => $c->id !== $category->id)));
                $change = ['target' => $target, 'status' => $forcedDemo ? CategoryChangeStatus::PENDING->value : $this->faker->randomElement([
                    CategoryChangeStatus::PENDING->value, CategoryChangeStatus::PENDING->value,
                    CategoryChangeStatus::APPROVED->value, CategoryChangeStatus::REJECTED->value,
                ])];
            }
            $finalCategoryId = $change && $change['status'] === CategoryChangeStatus::APPROVED->value ? $change['target']->id : $category->id;

            $this->buffer['registrations'][] = [
                'id' => $registrationId, 'runner_id' => $runnerId, 'event_id' => $event->id, 'category_id' => $finalCategoryId,
                'bib_number' => $hasBib ? 'JR-'.$bib : null, 'status' => $status,
                'slot_reserved_until' => in_array($status, [RegistrationStatus::VERIFIED->value, RegistrationStatus::CANCELLED->value], true)
                    ? $start : $reservedUntil,
                'created_at' => $createdAt, 'updated_at' => $createdAt,
            ];

            $this->log($registrationId, RegistrationAction::REGISTERED->value, null, $category->id, $runnerId, null, 'Pendaftaran peserta.', $createdAt);

            // transaksi pendaftaran
            $paymentStatus = match ($status) {
                RegistrationStatus::WAITING_PAYMENT->value, RegistrationStatus::WAITING_CONFIRMATION->value => PaymentStatus::PENDING->value,
                RegistrationStatus::REJECTED->value => PaymentStatus::REJECTED->value,
                RegistrationStatus::EXPIRED->value => PaymentStatus::EXPIRED->value,
                default => PaymentStatus::APPROVED->value,
            };
            $hasProof = $amount > 0 && $status !== RegistrationStatus::WAITING_PAYMENT->value && $status !== RegistrationStatus::EXPIRED->value;
            $paidAt = $createdAt->copy()->addMinutes($this->faker->numberBetween(5, 600));
            $reviewedAt = $paidAt->copy()->addMinutes($this->faker->numberBetween(10, 720));
            $reviewed = in_array($paymentStatus, [PaymentStatus::APPROVED->value, PaymentStatus::REJECTED->value], true);

            $this->buffer['transactions'][] = [
                'id' => (string) Str::uuid(), 'registration_id' => $registrationId, 'refund_request_id' => null,
                'category_change_request_id' => null,
                'transaction_type' => TransactionType::REGISTRATION->value, 'direction' => TransactionDirection::IN->value,
                'amount' => $amount, 'payment_method' => $method, 'payment_status' => $paymentStatus,
                'expired' => $reservedUntil, 'proof_path' => $hasProof ? $this->paymentProof() : null,
                'verified_by' => $reviewed ? $verifiedAdmin : null, 'verified_at' => $reviewed ? $reviewedAt : null,
                'notes' => match ($paymentStatus) {
                    PaymentStatus::APPROVED->value => 'Pembayaran terverifikasi.',
                    PaymentStatus::REJECTED->value => 'Bukti pembayaran tidak sesuai nominal.',
                    PaymentStatus::EXPIRED->value => 'Batas waktu pembayaran terlewati.',
                    default => null,
                },
                'created_at' => $createdAt, 'updated_at' => $reviewed ? $reviewedAt : $createdAt,
            ];

            if ($hasProof) {
                $this->log($registrationId, RegistrationAction::PAYMENT_SUBMITTED->value, null, null, $runnerId, null, 'Bukti pembayaran dikirim.', $paidAt);
            }
            if ($status === RegistrationStatus::EXPIRED->value) {
                $this->log($registrationId, RegistrationAction::REGISTRATION_EXPIRED->value, null, null, $adminId, null, 'Pendaftaran kedaluwarsa.', $reservedUntil);
            } elseif ($status === RegistrationStatus::REJECTED->value) {
                $this->log($registrationId, RegistrationAction::PAYMENT_REJECTED->value, null, null, $verifiedAdmin, null, 'Pembayaran ditolak.', $reviewedAt);
            } elseif ($hasBib) {
                $this->log($registrationId, RegistrationAction::PAYMENT_VERIFIED->value, null, null, $verifiedAdmin, null, 'Pembayaran diverifikasi.', $reviewedAt);
                $this->log($registrationId, RegistrationAction::TICKET_ISSUED->value, null, null, $verifiedAdmin, null, 'Tiket diterbitkan.', $reviewedAt);
            }

            if ($hasBib) {
                $this->seedTicketAndResult($registrationId, $category, $start, $isPast, $isCancelledEvent, $status, $reviewedAt, $createdAt, $finishers);
            }

            if ($change) {
                $this->seedCategoryChange($registrationId, $runnerId, $category, $change, $method, $verifiedAdmin);
            }
            if ($refundStatus !== null) {
                $this->seedRefund($registrationId, $runnerId, $event, $amount, $refundStatus, $verifiedAdmin, $reviewedAt, $isCancelledEvent);
            }
        }

        $this->rankFinishers($finishers);
    }

    /**
     * @param  array<int, array<string, mixed>>  $finishers
     */
    private function seedTicketAndResult(string $registrationId, object $category, Carbon $start, bool $isPast, bool $isCancelledEvent, string $status, Carbon $issuedAt, Carbon $createdAt, array &$finishers): void
    {
        $checkedIn = null;
        $resultStatus = null;
        if ($isPast && ! $isCancelledEvent && $status === RegistrationStatus::VERIFIED->value) {
            $resultStatus = $this->faker->randomElement(array_merge(
                array_fill(0, 80, RaceResultStatus::FINISHED->value),
                array_fill(0, 10, RaceResultStatus::DNF->value),
                array_fill(0, 6, RaceResultStatus::DNS->value),
                array_fill(0, 4, RaceResultStatus::DSQ->value),
            ));
            if ($resultStatus !== RaceResultStatus::DNS->value) {
                $checkedIn = $start->copy()->subMinutes($this->faker->numberBetween(30, 90));
            }
        }

        $this->buffer['tickets'][] = [
            'id' => (string) Str::uuid(), 'registration_id' => $registrationId,
            'token' => 'TKT-'.strtoupper(Str::random(20)),
            'checked_in' => $checkedIn, 'checked_by' => $checkedIn ? $this->faker->randomElement($this->adminIds) : null,
            'created_at' => $issuedAt, 'updated_at' => $checkedIn ?? $issuedAt,
        ];
        if ($checkedIn) {
            $this->log($registrationId, RegistrationAction::CHECKED_IN->value, null, null, $this->adminIds[0], null, 'Peserta check-in.', $checkedIn);
        }

        if ($resultStatus === null) {
            return;
        }

        $seconds = null;
        if ($resultStatus === RaceResultStatus::FINISHED->value || $resultStatus === RaceResultStatus::DSQ->value) {
            $pace = $this->faker->randomFloat(2, 5.0, $category->distance_km >= 50 ? 11.0 : 8.5);
            $seconds = (int) round($category->distance_km * $pace * 60);
        }
        $finishers[] = [
            'id' => (string) Str::uuid(), 'registration_id' => $registrationId, 'status' => $resultStatus,
            'seconds' => $seconds, 'category_id' => $category->id,

            'created_at' => $start->copy()->addHours(12), 'updated_at' => $start->copy()->addHours(12),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $finishers
     */
    private function rankFinishers(array $finishers): void
    {
        $finished = array_values(array_filter($finishers, fn ($r) => $r['status'] === RaceResultStatus::FINISHED->value));
        usort($finished, fn ($a, $b) => $a['seconds'] <=> $b['seconds']);
        $overall = [];
        $perCategory = [];
        $categoryRank = [];
        foreach ($finished as $i => $row) {
            $overall[$row['id']] = $i + 1;
            $perCategory[$row['category_id']] = ($perCategory[$row['category_id']] ?? 0) + 1;
            $categoryRank[$row['id']] = $perCategory[$row['category_id']];
        }

        foreach ($finishers as $row) {
            $this->buffer['race_results'][] = [
                'id' => $row['id'], 'registration_id' => $row['registration_id'], 'status' => $row['status'],
                'finish_time_seconds' => $row['status'] === RaceResultStatus::DNF->value ? null : $row['seconds'],
                'overall_rank' => $overall[$row['id']] ?? null, 'category_rank' => $categoryRank[$row['id']] ?? null,
                'created_at' => $row['created_at'], 'updated_at' => $row['updated_at'],
            ];
        }
    }

    /**
     * @param  array{target: object, status: string}  $change
     */
    private function seedCategoryChange(string $registrationId, string $runnerId, object $from, array $change, string $method, string $reviewerId): void
    {
        $target = $change['target'];
        $status = $change['status'];
        $requestedAt = $this->now->copy()->subDays($this->faker->numberBetween(1, 5));
        $difference = (float) $target->price - (float) $from->price;
        $type = $target->price > $from->price ? CategoryChangeType::UPGRADE->value : CategoryChangeType::DOWNGRADE->value;
        $changeId = (string) Str::uuid();
        $reviewedAt = $status === CategoryChangeStatus::PENDING->value ? null : $requestedAt->copy()->addHours(6);

        $this->buffer['category_change_requests'][] = [
            'id' => $changeId, 'registration_id' => $registrationId, 'type' => $type,
            'from_category_id' => $from->id, 'to_category_id' => $target->id, 'status' => $status,
            'price_difference' => $difference,
            'target_slot_reserved_until' => $status === CategoryChangeStatus::PENDING->value ? $this->now->copy()->addDays(2) : null,
            'reviewed_by' => $reviewedAt ? $reviewerId : null,
            'reason' => $this->faker->randomElement(['Ingin mencoba jarak yang lebih jauh.', 'Kondisi fisik kurang prima, ingin jarak lebih pendek.', 'Menyesuaikan target latihan.']),
            'reviewed_at' => $reviewedAt, 'created_at' => $requestedAt, 'updated_at' => $reviewedAt ?? $requestedAt,
        ];
        $this->log($registrationId, RegistrationAction::CATEGORY_CHANGE_REQUESTED->value, $from->id, $target->id, $runnerId, $changeId, 'Permintaan pindah kategori.', $requestedAt);

        if ($type === CategoryChangeType::UPGRADE->value && $status === CategoryChangeStatus::APPROVED->value) {
            $this->buffer['transactions'][] = [
                'id' => (string) Str::uuid(), 'registration_id' => $registrationId, 'refund_request_id' => null,
                'category_change_request_id' => $changeId,
                'transaction_type' => TransactionType::CATEGORY_CHANGE->value, 'direction' => TransactionDirection::IN->value,
                'amount' => $difference, 'payment_method' => $method,
                'payment_status' => PaymentStatus::APPROVED->value,
                'expired' => $this->now->copy()->addDays(2), 'proof_path' => $this->paymentProof(),
                'verified_by' => $reviewerId, 'verified_at' => $reviewedAt,
                'notes' => 'Selisih biaya pindah kategori.', 'created_at' => $requestedAt, 'updated_at' => $reviewedAt,
            ];
            $this->log($registrationId, RegistrationAction::CATEGORY_CHANGE_PAYMENT_SUBMITTED->value, $from->id, $target->id, $runnerId, $changeId, 'Pembayaran selisih dikirim.', $requestedAt->copy()->addHour());
        }
        if ($status === CategoryChangeStatus::APPROVED->value && $type === CategoryChangeType::DOWNGRADE->value) {
            // Downgrade: membuat refund_request dan transaksi REFUND setelah ditransfer.
            $refundId = (string) Str::uuid();
            $refundAmount = abs($difference);
            $refundedAt = $reviewedAt->copy()->addDay()->min($this->now);

            $this->buffer['refund_requests'][] = [
                'id' => $refundId, 'registration_id' => $registrationId,
                'category_change_request_id' => $changeId,
                'reason' => 'Pengembalian selisih harga downgrade kategori.',
                'refund_terms' => 'Pengembalian selisih harga kategori.', 'status' => RefundStatus::REFUNDED->value,
                'refund_percentage' => 0, 'refund_amount' => $refundAmount,
                'rejection_reason' => null, 'no_rekening' => $this->faker->numerify('##########'),
                'provider' => $this->faker->randomElement(self::BANKS), 'account_holder_name' => $this->faker->name(),
                'is_event_cancellation' => false, 'requested_at' => $reviewedAt,
                'reviewed_by' => $reviewerId, 'reviewed_at' => $reviewedAt, 'refunded_at' => $refundedAt,
                'proof_path' => $this->paymentProof(),
            ];
            $this->buffer['transactions'][] = [
                'id' => (string) Str::uuid(), 'registration_id' => $registrationId, 'refund_request_id' => $refundId,
                'category_change_request_id' => $changeId,
                'transaction_type' => TransactionType::REFUND->value, 'direction' => TransactionDirection::OUT->value,
                'amount' => $refundAmount, 'payment_method' => PaymentMethod::TRANSFER_BANK->value,
                'payment_status' => PaymentStatus::APPROVED->value,
                'expired' => null, 'proof_path' => $this->paymentProof(),
                'verified_by' => $reviewerId, 'verified_at' => $refundedAt,
                'notes' => 'Pengembalian selisih downgrade (bukti transfer dicatat admin).', 'created_at' => $refundedAt, 'updated_at' => $refundedAt,
            ];
        }
        if ($status === CategoryChangeStatus::APPROVED->value) {
            $this->log($registrationId, RegistrationAction::CATEGORY_CHANGE_APPROVED->value, $from->id, $target->id, $reviewerId, $changeId, 'Pindah kategori disetujui.', $reviewedAt);
        } elseif ($status === CategoryChangeStatus::REJECTED->value) {
            $this->log($registrationId, RegistrationAction::CATEGORY_CHANGE_REJECTED->value, $from->id, $target->id, $reviewerId, $changeId, 'Pindah kategori ditolak.', $reviewedAt);
        }
    }

    private function seedRefund(string $registrationId, string $runnerId, object $event, float $amount, string $status, string $reviewerId, Carbon $after, bool $isCancelledEvent): void
    {
        $refundId = (string) Str::uuid();
        $percentage = $isCancelledEvent ? 100.0 : (float) $event->refund_percentage;
        $refundAmount = round($amount * $percentage / 100, 2);
        $requestedAt = $after->copy()->addDays($this->faker->numberBetween(1, 6))->min($this->now);
        $reviewedAt = $status === RefundStatus::PENDING->value ? null : $requestedAt->copy()->addHours(8);
        $refundedAt = $status === RefundStatus::REFUNDED->value ? $reviewedAt->copy()->addDay() : null;
        $rejected = $status === RefundStatus::REJECTED->value;

        $this->buffer['refund_requests'][] = [
            'id' => $refundId, 'registration_id' => $registrationId,
            'category_change_request_id' => null,
            'reason' => $isCancelledEvent ? 'Event dibatalkan oleh penyelenggara.' : $this->faker->randomElement(['Berhalangan hadir.', 'Cedera saat latihan.', 'Jadwal bentrok dengan pekerjaan.']),
            'refund_terms' => $isCancelledEvent ? 'Event dibatalkan oleh penyelenggara: refund 100%.' : ($event->refund_terms ? Carbon::parse($event->refund_terms)->toIso8601String() : null), 'status' => $status,
            'refund_percentage' => $percentage, 'refund_amount' => $rejected ? 0 : $refundAmount,
            'rejection_reason' => $rejected ? 'Pengajuan melewati batas waktu refund.' : null,
            'no_rekening' => $isCancelledEvent ? null : $this->faker->numerify('##########'),
            'provider' => $isCancelledEvent ? null : $this->faker->randomElement(self::BANKS),
            'account_holder_name' => $isCancelledEvent ? null : $this->faker->name(),
            'is_event_cancellation' => $isCancelledEvent,
            'requested_at' => $requestedAt, 'reviewed_by' => $reviewedAt ? $reviewerId : null,
            'reviewed_at' => $reviewedAt, 'refunded_at' => $refundedAt,
            'proof_path' => $refundedAt ? $this->paymentProof() : null,
        ];
        $this->log($registrationId, RegistrationAction::REFUND_REQUESTED->value, null, null, $runnerId, null, 'Pengajuan refund.', $requestedAt);

        if ($status === RefundStatus::APPROVED->value || $status === RefundStatus::REFUNDED->value) {
            $this->log($registrationId, RegistrationAction::REFUND_APPROVED->value, null, null, $reviewerId, null, 'Refund disetujui.', $reviewedAt);
        } elseif ($rejected) {
            $this->log($registrationId, RegistrationAction::REFUND_REJECTED->value, null, null, $reviewerId, null, 'Refund ditolak.', $reviewedAt);
        }
        if ($refundedAt) {
            $this->log($registrationId, RegistrationAction::REFUNDED->value, null, null, $reviewerId, null, 'Dana dikembalikan.', $refundedAt);
            $this->buffer['transactions'][] = [
                'id' => (string) Str::uuid(), 'registration_id' => $registrationId, 'refund_request_id' => $refundId,
                'category_change_request_id' => null,
                'transaction_type' => TransactionType::REFUND->value, 'direction' => TransactionDirection::OUT->value,
                'amount' => $refundAmount, 'payment_method' => PaymentMethod::TRANSFER_BANK->value,
                'payment_status' => PaymentStatus::APPROVED->value, 'expired' => null, 'proof_path' => $this->paymentProof(),
                'verified_by' => $reviewerId, 'verified_at' => $refundedAt, 'notes' => 'Refund ditransfer.',
                'created_at' => $refundedAt, 'updated_at' => $refundedAt,
            ];
        }
    }

    private function pickStatus(bool $isPast, bool $isCancelledEvent): string
    {
        $weights = match (true) {
            $isCancelledEvent => [
                RegistrationStatus::CANCELLED->value => 70,
                RegistrationStatus::EXPIRED->value => 30,
            ],
            $isPast => [
                RegistrationStatus::VERIFIED->value => 78,
                RegistrationStatus::CANCELLED->value => 7,
                RegistrationStatus::REJECTED->value => 5,
                RegistrationStatus::EXPIRED->value => 10,
            ],
            default => [
                RegistrationStatus::VERIFIED->value => 52,
                RegistrationStatus::WAITING_PAYMENT->value => 14,
                RegistrationStatus::WAITING_CONFIRMATION->value => 12,
                RegistrationStatus::REJECTED->value => 6,
                RegistrationStatus::EXPIRED->value => 8,
                RegistrationStatus::CANCELLED->value => 8,
            ],
        };

        $roll = $this->faker->numberBetween(1, array_sum($weights));
        foreach ($weights as $status => $weight) {
            if (($roll -= $weight) <= 0) {
                return (string) $status;
            }
        }

        return RegistrationStatus::VERIFIED->value;
    }

    private function paymentProof(): string
    {
        $n = $this->faker->numberBetween(1, 6);

        return $this->asset('images/payment-proofs/demo-payment-'.$n.'.svg', ['#16a34a', '#0d9488', '#2563eb', '#7c3aed', '#c2410c', '#be123c'][$n - 1], 'BUKTI BAYAR #'.$n);
    }

    private function randomDate(Carbon $from, Carbon $to): Carbon
    {
        if ($to->lessThanOrEqualTo($from)) {
            return $from->copy();
        }

        return Carbon::createFromTimestamp($this->faker->numberBetween($from->timestamp, $to->timestamp));
    }

    private function log(string $registrationId, string $action, ?string $from, ?string $to, ?string $actor, ?string $related, string $notes, Carbon $at): void
    {
        $this->buffer['registration_logs'][] = [
            'id' => (string) Str::uuid(), 'registration_id' => $registrationId, 'action' => $action,
            'from_category_id' => $from, 'to_category_id' => $to, 'actor_by' => $actor,
            'related_request_id' => $related, 'notes' => $notes, 'created_at' => $at, 'updated_at' => $at,
        ];
    }

    private function flush(): void
    {
        foreach (['registrations', 'category_change_requests', 'refund_requests', 'transactions', 'registration_logs', 'tickets', 'race_results'] as $table) {
            foreach (array_chunk($this->buffer[$table] ?? [], 200) as $chunk) {
                DB::table($table)->insert($chunk);
            }
        }
    }
}
