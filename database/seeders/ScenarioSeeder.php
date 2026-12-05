<?php

namespace Database\Seeders;

use App\Enums\CategoryChangeStatus;
use App\Enums\CategoryChangeType;
use App\Enums\EventRole;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\RaceResultStatus;
use App\Enums\RefundStatus;
use App\Enums\RegistrationAction;
use App\Enums\RegistrationStatus;
use App\Enums\TransactionDirection;
use App\Enums\TransactionType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Services\Registration\BibNumberService;
use Database\Seeders\Concerns\CreatesDemoAssets;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Data skenario deterministik untuk QA / integration test / regression test.
 *
 * Semua akun memakai password "password" dan berformat qa.{kunci}@example.com.
 * Seluruh event diawali "QA " dan bisa dibedakan dari data demo EventSeeder.
 * Daftar skenario beserta akunnya dicetak di akhir proses seeding.
 */
class ScenarioSeeder extends Seeder
{
    use CreatesDemoAssets;

    private Carbon $now;

    private string $password;

    private int $counter = 0;

    /** @var array<string, string> kunci → user id */
    private array $users = [];

    /** @var array<string, string> */
    private array $organizers = [];

    /** @var array<string, array<string, mixed>> */
    private array $events = [];

    /** @var array<string, array<int, array{id: string, price: float}>> */
    private array $categories = [];

    /** @var array<int, string> distance km → category_type id */
    private array $categoryTypes = [];

    /** @var array<string, int> */
    private array $bibCounters = [];

    /** @var array<string, string> */
    private array $bibPrefixes = [];

    /** @var array<string, array<int, array<string, mixed>>> */
    private array $buffer = [];

    /** @var array<int, array{0: string, 1: string, 2: string}> */
    private array $catalog = [];

    public function run(): void
    {
        $this->now = now();
        $this->password = Hash::make('password');
        $this->categoryTypes = DB::table('category_types')->pluck('id', 'distance_km')->all();

        $this->seedActors();
        $this->seedOpenRegistrationEvent();
        $this->seedLastSlotEvent();
        $this->seedRegistrationWindowEvents();
        $this->seedDraftEvent();
        $this->seedCancelledEvent();
        $this->seedRaceDayEvent();
        $this->seedAwaitingResultsEvent();
        $this->seedCompletedEvent();
        $this->seedManyTransactionsRunner();
        $this->seedSpareRunners();
        $this->flush();

        foreach ($this->bibCounters as $categoryId => $last) {
            DB::table('categories')->where('id', $categoryId)->update(['bib_last_number' => $last]);
        }

        $this->command?->info('Skenario QA (password semua akun: "password"):');
        $this->command?->table(['Event', 'Skenario', 'Akun / Keterangan'], $this->catalog);
    }

    // ------------------------------------------------------------------
    // Aktor
    // ------------------------------------------------------------------

    private function seedActors(): void
    {
        $this->admin('leader', 'QA Leader Event A');
        $this->admin('edit', 'QA Edit Event A');
        $this->admin('view', 'QA View Event A');
        $this->admin('outsider', 'QA Admin Event Lain');
        $this->admin('stale', 'QA Admin Organizer Dicabut');

        $this->note('-', 'Admin Leader event A (publish/cancel/delete)', 'qa.leader@example.com');
        $this->note('-', 'Admin Edit event A (tanpa publish/cancel/delete)', 'qa.edit@example.com');
        $this->note('-', 'Admin View event A (read-only)', 'qa.view@example.com');
        $this->note('-', 'Admin event lain, Leader di event D saja (uji IDOR C1)', 'qa.outsider@example.com');
        $this->note('-', 'Admin di event_admins tapi bukan organizer_admins (flag basi M-EV-4)', 'qa.stale@example.com');

        $this->organizers['a'] = $this->organizer('QA Organizer', 'qa.organizer@example.com', ['leader' => 'Race Director', 'edit' => 'Event Manager', 'view' => 'Operations Lead']);
        $this->organizers['b'] = $this->organizer('QA Organizer Lain', 'qa.organizer2@example.com', ['outsider' => 'Race Director']);

        $this->user('unverified', 'QA Belum Verifikasi', UserRole::Runner->value, verified: false, withProfile: false);
        $this->user('noprofile', 'QA Profil Kosong', UserRole::Runner->value, withProfile: false, profileComplete: false);
        $this->note('-', 'Runner email belum terverifikasi (login 403)', 'qa.unverified@example.com');
        $this->note('-', 'Runner profil belum lengkap (profile_status=false, tanpa data runner)', 'qa.noprofile@example.com');

        $google = $this->user('google', 'QA Akun Google', UserRole::Runner->value);
        DB::table('accounts')->insert([
            'user_id' => $google, 'provider' => 'google', 'provider_account_id' => 'qa-google-account',
            'created_at' => $this->now, 'updated_at' => $this->now,
        ]);
        $this->note('-', 'Runner tertaut akun Google (uji OAuth, H10)', 'qa.google@example.com');
    }

    // ------------------------------------------------------------------
    // Event A: pendaftaran terbuka, berisi hampir semua state workflow
    // ------------------------------------------------------------------

    private function seedOpenRegistrationEvent(): void
    {
        $start = $this->now->copy()->addDays(30)->setTime(6, 0);
        $this->event('open', 'a', 'QA Open Registration', 'published', $start, ['admins' => ['leader', 'edit', 'view', 'stale']]);
        $this->category('open', 5, 100000, 100);
        $this->category('open', 10, 150000, 6);
        $this->category('open', 20, 0, 50);
        $this->category('open', 21, 250000, 50);
        $this->category('open', 42, 400000, null);

        $e = 'QA Open Registration';
        $this->note($e, 'Kategori 10K kuota 6, terisi 5 → sisa 1 slot', '-');
        $this->note($e, 'Kategori 20K gratis (harga 0, M-REG-4)', '-');
        $this->note($e, 'Kategori 42K tanpa kuota (max_participant null, M-REG-3)', '-');

        $reg = fn (string $key, int $km, string $status, string $desc, array $o = []): string => $this->register($key, 'open', $km, $status, $desc, $o);

        // Alur pembayaran
        $reg('waiting_fresh', 5, RegistrationStatus::WAITING_PAYMENT->value, 'WAITING_PAYMENT, sisa waktu 20 jam', ['reserved' => $this->now->copy()->addHours(20), 'created' => $this->now->copy()->subHours(4)]);
        $reg('waiting_ending', 5, RegistrationStatus::WAITING_PAYMENT->value, 'WAITING_PAYMENT, kedaluwarsa 3 menit lagi', ['reserved' => $this->now->copy()->addMinutes(3), 'created' => $this->now->copy()->subHours(24)->addMinutes(3)]);
        $reg('waiting_swept', 5, RegistrationStatus::WAITING_PAYMENT->value, 'WAITING_PAYMENT lewat batas, belum disapu scheduler (app:expire-transactions)', ['reserved' => $this->now->copy()->subHours(2), 'created' => $this->now->copy()->subHours(26)]);
        $reg('confirm_fresh', 5, RegistrationStatus::WAITING_CONFIRMATION->value, 'WAITING_CONFIRMATION, bukti sudah diunggah (siap approve/reject)', ['reserved' => $this->now->copy()->addHours(10), 'created' => $this->now->copy()->subHours(14)]);
        $reg('confirm_late', 5, RegistrationStatus::WAITING_CONFIRMATION->value, 'WAITING_CONFIRMATION lewat batas 24 jam, admin telat review (C6)', ['reserved' => $this->now->copy()->subHours(3), 'created' => $this->now->copy()->subHours(27)]);
        $reg('rejected', 5, RegistrationStatus::REJECTED->value, 'Pembayaran ditolak admin');
        $reg('expired', 5, RegistrationStatus::EXPIRED->value, 'Pendaftaran EXPIRED (runner tidak bisa daftar ulang, H3)');

        // Bib & tiket
        $reg('verified', 5, RegistrationStatus::VERIFIED->value, 'VERIFIED + tiket, belum check-in', ['token' => 'OPEN-VERIFIED']);
        $reg('verified_no_ticket', 5, RegistrationStatus::VERIFIED->value, 'VERIFIED tapi tiket belum terbit (job IssueRegistrationTicket hilang)', ['ticket' => false]);
        $reg('bib_manual', 10, RegistrationStatus::WAITING_CONFIRMATION->value, 'Bib diisi manual admin (…-003) = bib otomatis berikutnya, counter kategori baru 2 (C7)', ['bib' => $this->bibPrefix('open', 10).'-003']);
        $reg('bib_next', 10, RegistrationStatus::WAITING_CONFIRMATION->value, 'Approve harus melompati bib manual di atas');
        $reg('free_category', 20, RegistrationStatus::VERIFIED->value, 'Kategori gratis (Rp0): langsung VERIFIED + BIB + tiket, transaksi APPROVED Rp0 (P0-A)', ['amount' => 0, 'token' => 'OPEN-FREE']);

        // Ganti kategori
        $upgradeId = $reg('upgrade_pending', 10, RegistrationStatus::VERIFIED->value, 'VERIFIED, slot_reserved_until sudah lewat + upgrade 10K→21K PENDING (C2)', ['reserved' => $this->now->copy()->subDays(5), 'created' => $this->now->copy()->subDays(8)]);
        $this->changeRequest($upgradeId, 'upgrade_pending', 'open', 10, 21, CategoryChangeStatus::PENDING->value);

        $waitingUpgradeId = $reg('upgrade_unpaid', 10, RegistrationStatus::WAITING_PAYMENT->value, 'Upgrade 5K→10K disetujui, WAITING_PAYMENT, slot lewat batas: scheduler harus mengembalikan ke 5K + VERIFIED (P0-B)', ['reserved' => $this->now->copy()->subDays(4), 'created' => $this->now->copy()->subDays(7), 'proof' => true, 'amount' => 100000, 'paymentStatus' => PaymentStatus::APPROVED->value]);
        $this->changeRequest($waitingUpgradeId, 'upgrade_unpaid', 'open', 5, 10, CategoryChangeStatus::APPROVED->value, ['paid' => false]);

        $downgradeId = $reg('downgrade_pending', 21, RegistrationStatus::VERIFIED->value, 'VERIFIED + downgrade 21K→5K PENDING');
        $this->changeRequest($downgradeId, 'downgrade_pending', 'open', 21, 5, CategoryChangeStatus::PENDING->value);

        $downgradeDoneId = $reg('downgrade_done', 10, RegistrationStatus::VERIFIED->value, 'Downgrade 21K→10K APPROVED, refund downgrade selesai ditransfer (M-CC-3)', ['amount' => 250000]);
        $this->changeRequest($downgradeDoneId, 'downgrade_done', 'open', 21, 10, CategoryChangeStatus::APPROVED->value);

        $rejectedChangeId = $reg('change_rejected', 5, RegistrationStatus::VERIFIED->value, 'VERIFIED, pengajuan pindah ke 10K ditolak');
        $this->changeRequest($rejectedChangeId, 'change_rejected', 'open', 5, 10, CategoryChangeStatus::REJECTED->value);

        // Refund
        $pendingRefundId = $reg('refund_pending', 5, RegistrationStatus::VERIFIED->value, 'VERIFIED + refund PENDING (C3: GET detail)');
        $this->refund($pendingRefundId, 'refund_pending', 'open', RefundStatus::PENDING->value);

        $approvedRefundId = $reg('refund_approved', 5, RegistrationStatus::VERIFIED->value, 'VERIFIED + refund APPROVED, menunggu transfer (langkah REFUNDED)');
        $this->refund($approvedRefundId, 'refund_approved', 'open', RefundStatus::APPROVED->value);

        $rejectedRefundId = $reg('refund_rejected', 5, RegistrationStatus::VERIFIED->value, 'VERIFIED + refund REJECTED (boleh ajukan lagi?)');
        $this->refund($rejectedRefundId, 'refund_rejected', 'open', RefundStatus::REJECTED->value);

        $refundedId = $reg('refunded', 5, RegistrationStatus::CANCELLED->value, 'CANCELLED, refund REFUNDED + transaksi OUT', ['token' => 'OPEN-REFUNDED']);
        $this->refund($refundedId, 'refunded', 'open', RefundStatus::REFUNDED->value);

        $this->registerUser('runner@example.com', 'open', 5, RegistrationStatus::VERIFIED->value, 'Demo Runner: VERIFIED + tiket', ['token' => 'OPEN-DEMO']);
    }

    // ------------------------------------------------------------------
    // Event B: sisa 1 slot (load test LT-01)
    // ------------------------------------------------------------------

    private function seedLastSlotEvent(): void
    {
        $this->event('last_slot', 'a', 'QA Last Slot', 'published', $this->now->copy()->addDays(14)->setTime(6, 0), ['admins' => ['leader', 'edit', 'view']]);
        $this->category('last_slot', 5, 50000, 3);

        $this->register('slot_filler_1', 'last_slot', 5, RegistrationStatus::VERIFIED->value, 'Pengisi kuota 1 (VERIFIED)');
        $this->register('slot_filler_2', 'last_slot', 5, RegistrationStatus::WAITING_CONFIRMATION->value, 'Pengisi kuota 2 (WAITING_CONFIRMATION menghitung kuota)');
        $this->register('slot_expired', 'last_slot', 5, RegistrationStatus::EXPIRED->value, 'EXPIRED tidak menghitung kuota');
        $this->note('QA Last Slot', 'Kuota 3, terisi 2 → sisa 1. Gunakan qa.racer01 … qa.racer10 (tanpa registrasi) untuk uji paralel H1/LT-01', 'qa.racer01@example.com');
    }

    // ------------------------------------------------------------------
    // Event C & D: jendela pendaftaran + event organizer lain
    // ------------------------------------------------------------------

    private function seedRegistrationWindowEvents(): void
    {
        $this->event('closed', 'a', 'QA Registration Closed', 'published', $this->now->copy()->addDays(10)->setTime(6, 0), [
            'open' => $this->now->copy()->subDays(30), 'close' => $this->now->copy()->subDay(), 'admins' => ['leader', 'edit', 'view'],
        ]);
        $this->category('closed', 5, 75000, 50);
        $this->note('QA Registration Closed', 'registration_close_at sudah lewat (H2: registrasi baru harus ditolak)', '-');

        $this->event('not_open', 'b', 'QA Registration Not Open Yet', 'published', $this->now->copy()->addDays(60)->setTime(6, 0), [
            'open' => $this->now->copy()->addDays(5), 'close' => $this->now->copy()->addDays(58), 'admins' => ['outsider' => EventRole::Leader->value],
        ]);
        $this->category('not_open', 10, 125000, 80);
        $this->note('QA Registration Not Open Yet', 'registration_open_at di masa depan; milik organizer B, target IDOR C1 (korban untuk qa.leader/edit)', 'admin: qa.outsider@example.com');
    }

    // ------------------------------------------------------------------
    // Event E: draft
    // ------------------------------------------------------------------

    private function seedDraftEvent(): void
    {
        $this->event('draft', 'a', 'QA Draft Event', 'draft', $this->now->copy()->addDays(90)->setTime(6, 0), ['admins' => ['leader', 'edit', 'view'], 'gear' => false]);
        $this->category('draft', 10, 150000, null);
        $this->note('QA Draft Event', 'Draft tanpa gear/rute/kuota (publish harus ditolak; registrasi ke draft harus ditolak, H2/H5)', 'admin: qa.leader@example.com');
    }

    // ------------------------------------------------------------------
    // Event F: dibatalkan
    // ------------------------------------------------------------------

    private function seedCancelledEvent(): void
    {
        $this->event('cancelled', 'a', 'QA Cancelled Event', 'cancelled', $this->now->copy()->addDays(12)->setTime(6, 0), ['admins' => ['leader', 'edit', 'view'], 'refund' => 100]);
        $this->category('cancelled', 10, 150000, 50);

        $v1 = $this->register('cancel_verified_1', 'cancelled', 10, RegistrationStatus::VERIFIED->value, 'Event cancelled, peserta VERIFIED: refund massal 100% APPROVED, tinggal catat bukti transfer (P0-F)');
        $this->refund($v1, 'cancel_verified_1', 'cancelled', RefundStatus::APPROVED->value);
        $v2 = $this->register('cancel_verified_2', 'cancelled', 10, RegistrationStatus::VERIFIED->value, 'Event cancelled, peserta VERIFIED #2: refund massal 100% APPROVED, check-in harus ditolak (token TKT-QA-CANCEL-2)', ['token' => 'CANCEL-2']);
        $this->refund($v2, 'cancel_verified_2', 'cancelled', RefundStatus::APPROVED->value);
        $id = $this->register('cancel_refund', 'cancelled', 10, RegistrationStatus::VERIFIED->value, 'Event cancelled, request sukarela PENDING yang diubah jadi refund 100%');
        $this->refund($id, 'cancel_refund', 'cancelled', RefundStatus::PENDING->value);
        $this->register('cancel_waiting', 'cancelled', 10, RegistrationStatus::WAITING_PAYMENT->value, 'Event cancelled, masih WAITING_PAYMENT');
    }

    // ------------------------------------------------------------------
    // Event G: hari-H, check-in
    // ------------------------------------------------------------------

    private function seedRaceDayEvent(): void
    {
        $start = $this->now->copy()->addHour()->startOfMinute();
        $this->event('race_day', 'a', 'QA Race Day', 'published', $start, [
            'open' => $this->now->copy()->subDays(40), 'close' => $this->now->copy()->subHours(6), 'admins' => ['leader', 'edit', 'view'],
        ]);
        $this->category('race_day', 5, 100000, 30);
        $this->category('race_day', 10, 150000, 30);

        $this->register('rd_fresh', 'race_day', 5, RegistrationStatus::VERIFIED->value, 'Siap check-in (token TKT-QA-RACEDAY-FRESH)', ['token' => 'RACEDAY-FRESH']);
        $this->register('rd_fresh_10k', 'race_day', 10, RegistrationStatus::VERIFIED->value, 'Siap check-in 10K (token TKT-QA-RACEDAY-10K)', ['token' => 'RACEDAY-10K']);
        $this->register('rd_checked', 'race_day', 5, RegistrationStatus::VERIFIED->value, 'Sudah check-in (409 saat check-in ulang, H13)', ['token' => 'RACEDAY-DONE', 'checkedIn' => $this->now->copy()->subMinutes(20)]);
        $this->register('rd_checked_10k', 'race_day', 10, RegistrationStatus::VERIFIED->value, 'Sudah check-in 10K', ['token' => 'RACEDAY-DONE-10K', 'checkedIn' => $this->now->copy()->subMinutes(10)]);
        $this->register('rd_unpaid', 'race_day', 5, RegistrationStatus::WAITING_CONFIRMATION->value, 'Belum VERIFIED, check-in harus 409');
        $this->register('rd_refunded', 'race_day', 5, RegistrationStatus::CANCELLED->value, 'CANCELLED + tiket lama, check-in harus ditolak', ['token' => 'RACEDAY-CANCELLED']);
    }

    // ------------------------------------------------------------------
    // Event H: sudah lewat, hasil belum diimport
    // ------------------------------------------------------------------

    private function seedAwaitingResultsEvent(): void
    {
        $start = $this->now->copy()->subDays(3)->setTime(6, 0);
        $this->event('awaiting', 'a', 'QA Awaiting Results', 'published', $start, ['open' => $start->copy()->subDays(40), 'close' => $start->copy()->subDays(2), 'admins' => ['leader', 'edit', 'view']]);
        $this->category('awaiting', 5, 90000, 50);
        $this->category('awaiting', 10, 140000, 50);

        foreach (['aw_finisher_1' => 5, 'aw_finisher_2' => 5, 'aw_finisher_3' => 10, 'aw_finisher_4' => 10, 'aw_dnf' => 10] as $key => $km) {
            $this->register($key, 'awaiting', $km, RegistrationStatus::VERIFIED->value, 'Peserta event lewat (belum ada hasil), siap import CSV', ['token' => strtoupper(str_replace('_', '-', $key)), 'checkedIn' => $start->copy()->subMinutes(45)]);
        }
        $this->register('aw_dns', 'awaiting', 5, RegistrationStatus::VERIFIED->value, 'Tidak hadir (tiket tidak check-in → DNS)', ['token' => 'AW-DNS']);
        $this->register('aw_refunded', 'awaiting', 5, RegistrationStatus::CANCELLED->value, 'CANCELLED + refund; jangan ikut hasil (M-RR-2)', ['token' => 'AW-REFUNDED']);
        $this->note('QA Awaiting Results', 'Event published sudah lewat. Uji W6: export → preview → import (H14, M-RR-1…4)', 'admin: qa.leader@example.com');
        $this->note('QA Race Day', 'Event sedang berjalan (end_date belum lewat): preview/import race result harus ditolak 422 sampai end_date terlewati (P1-G)', 'admin: qa.leader@example.com');
    }

    // ------------------------------------------------------------------
    // Event I: completed + hasil lomba
    // ------------------------------------------------------------------

    private function seedCompletedEvent(): void
    {
        $start = $this->now->copy()->subDays(14)->setTime(6, 0);
        $this->event('completed', 'a', 'QA Completed Event', 'completed', $start, ['open' => $start->copy()->subDays(40), 'close' => $start->copy()->subDays(2), 'admins' => ['leader', 'edit', 'view']]);
        $this->category('completed', 5, 90000, 50);
        $this->category('completed', 10, 140000, 50);

        $rows = [
            // [kunci, jarak, status, detik]
            ['fin_5k_1', 5, RaceResultStatus::FINISHED->value, 1260],
            ['fin_5k_2', 5, RaceResultStatus::FINISHED->value, 1380],
            ['fin_5k_3', 5, RaceResultStatus::FINISHED->value, 1380],
            ['fin_5k_4', 5, RaceResultStatus::FINISHED->value, 1800],
            ['fin_5k_dnf', 5, RaceResultStatus::DNF->value, null],
            ['fin_5k_dsq', 5, RaceResultStatus::DSQ->value, 1100],
            ['fin_5k_dns', 5, RaceResultStatus::DNS->value, null],
            ['fin_10k_1', 10, RaceResultStatus::FINISHED->value, 2700],
            ['fin_10k_2', 10, RaceResultStatus::FINISHED->value, 3100],
            ['fin_10k_3', 10, RaceResultStatus::FINISHED->value, 3900],
            ['fin_10k_dnf', 10, RaceResultStatus::DNF->value, null],
        ];

        $results = [];
        foreach ($rows as [$key, $km, $resultStatus, $seconds]) {
            $registrationId = $this->register($key, 'completed', $km, RegistrationStatus::VERIFIED->value, 'Hasil lomba '.$resultStatus.($seconds ? ' ('.gmdate('H:i:s', $seconds).')' : ''), [
                'token' => strtoupper(str_replace('_', '-', $key)),
                'checkedIn' => $resultStatus === RaceResultStatus::DNS->value ? null : $start->copy()->subMinutes(40),
            ]);
            $results[] = ['registration_id' => $registrationId, 'km' => $km, 'status' => $resultStatus, 'seconds' => $seconds];
        }

        $refundedId = $this->register('fin_refunded', 'completed', 5, RegistrationStatus::CANCELLED->value, 'CANCELLED + masih punya hasil lomba (M-RR-2)', ['token' => 'FIN-REFUNDED']);
        $this->refund($refundedId, 'fin_refunded', 'completed', RefundStatus::REFUNDED->value);
        $results[] = ['registration_id' => $refundedId, 'km' => 5, 'status' => RaceResultStatus::FINISHED->value, 'seconds' => 1500];

        $this->raceResults($results, $start->copy()->addHours(8));
        $this->note('QA Completed Event', 'Hasil publik: ranking dengan waktu seri (5K 23:00 ×2), DNF/DNS/DSQ, lintas kategori (M-RR-1)', '-');
    }

    // ------------------------------------------------------------------
    // Runner dengan banyak transaksi (F-1) & runner cadangan
    // ------------------------------------------------------------------

    private function seedManyTransactionsRunner(): void
    {
        $eventIds = DB::table('events')
            ->where('status', 'published')
            ->where('start_date', '>', $this->now)
            ->where('slug', 'not like', 'qa-%')
            ->whereIn('id', DB::table('categories')->select('event_id'))
            ->orderBy('start_date')
            ->limit(11)
            ->pluck('id');

        $runnerId = $this->runnerId('manytrx');
        foreach ($eventIds as $index => $eventId) {
            $category = DB::table('categories')->where('event_id', $eventId)->orderBy('price')->first(['id', 'price']);
            $this->insertRegistrationRows($runnerId, $eventId, $category->id, (float) $category->price, RegistrationStatus::WAITING_PAYMENT->value, [
                'created' => $this->now->copy()->subMinutes(30 + $index),
            ]);
        }
        $this->note('(event demo)', 'Runner dengan >10 transaksi → resolveTransactionId frontend hanya halaman 1 (F-1)', 'qa.manytrx@example.com');
    }

    private function seedSpareRunners(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            $this->runnerId(sprintf('racer%02d', $i));
        }
    }

    // ------------------------------------------------------------------
    // Builder: user, organizer, event, category
    // ------------------------------------------------------------------

    private function user(string $key, string $name, string $role, bool $verified = true, bool $withProfile = true, bool $profileComplete = true): string
    {
        $this->counter++;
        $id = (string) Str::uuid();
        DB::table('users')->insert([
            'id' => $id, 'name' => $name, 'email' => "qa.{$key}@example.com",
            'email_verified_at' => $verified ? $this->now : null, 'password' => $this->password,
            'role' => $role, 'profile_status' => $profileComplete, 'avatar' => null,
            'phone_number' => '0899'.sprintf('%08d', $this->counter),
            'created_at' => $this->now, 'updated_at' => $this->now,
        ]);
        $this->users[$key] = $id;

        if ($role === UserRole::Runner->value && $withProfile) {
            DB::table('runners')->insert([
                'id' => $id, 'gender' => $this->counter % 2 === 0 ? 'female' : 'male',
                'date_of_birth' => (1980 + $this->counter % 25).'-0'.(1 + $this->counter % 9).'-15',
                'id_card' => '3299'.sprintf('%012d', $this->counter), 'type_id_card' => 'ktp',
                'blood_type' => ['A', 'B', 'AB', 'O'][$this->counter % 4],
                'created_at' => $this->now, 'updated_at' => $this->now,
            ]);
            DB::table('emergency_contacts')->insert([
                'id' => (string) Str::uuid(), 'runner_id' => $id, 'contact_name' => 'Kontak '.$name,
                'relationship' => 'Sibling', 'phone_number' => '0858'.sprintf('%08d', $this->counter),
                'created_at' => $this->now, 'updated_at' => $this->now,
            ]);
        }

        return $id;
    }

    private function admin(string $key, string $name): string
    {
        return $this->user($key, $name, UserRole::Admin->value, withProfile: false);
    }

    private function runnerId(string $key): string
    {
        return $this->users[$key] ??= $this->user($key, 'QA '.Str::headline($key), UserRole::Runner->value);
    }

    /**
     * @param  array<string, string>  $admins  kunci admin → posisi
     */
    private function organizer(string $name, string $email, array $admins): string
    {
        $id = (string) Str::uuid();
        DB::table('organizers')->insert([
            'id' => $id, 'name' => $name, 'logo' => null, 'description' => 'Organizer khusus skenario QA.',
            'email' => $email, 'phone_number' => '0813'.sprintf('%08d', crc32($email) % 100000000),
            'created_at' => $this->now, 'updated_at' => $this->now,
        ]);
        foreach ($admins as $key => $position) {
            DB::table('organizer_admins')->insert([
                'id' => (string) Str::uuid(), 'organizer_id' => $id, 'admin_id' => $this->users[$key],
                'position' => $position, 'created_at' => $this->now, 'updated_at' => $this->now,
            ]);
        }

        return $id;
    }

    /**
     * @param  array{open?: Carbon, close?: Carbon, refund_terms?: Carbon, admins?: array<int|string, string>, refund?: int, gear?: bool}  $o
     */
    private function event(string $key, string $organizerKey, string $name, string $status, Carbon $start, array $o = []): void
    {
        $id = (string) Str::uuid();
        $slug = Str::slug($name);
        $creator = $organizerKey === 'b' ? $this->users['outsider'] : $this->users['leader'];
        $refundTerms = $o['refund_terms'] ?? $start->copy()->subDays(14);

        DB::table('events')->insert([
            'id' => $id, 'organizer_id' => $this->organizers[$organizerKey], 'name' => $name, 'slug' => $slug,
            'type' => 'run', 'start_date' => $start, 'end_date' => $start->copy()->addHours(6),
            'start_location' => 'Lapangan QA, Jakarta', 'latitude' => -6.2, 'longitude' => 106.816666,
            'description' => $name.' adalah event khusus skenario QA.',
            'banner_image' => $this->asset('images/events/'.$slug.'.svg', '#334155', strtoupper($name)),
            'refund_terms' => $refundTerms, 'refund_percentage' => $o['refund'] ?? 80,
            'status' => $status, 'created_by' => $creator,
            'registration_open_at' => $o['open'] ?? $start->copy()->subDays(30),
            'registration_close_at' => $o['close'] ?? $start->copy()->subDays(2),
            'created_at' => $this->now, 'updated_at' => $this->now,
        ]);

        $this->events[$key] = ['id' => $id, 'start' => $start, 'refund' => $o['refund'] ?? 80, 'refund_terms' => $refundTerms, 'gear' => $o['gear'] ?? true, 'name' => $name];

        foreach ($o['admins'] ?? [] as $adminKey => $permission) {
            if (is_int($adminKey)) {
                $adminKey = $permission;
                $permission = match ($adminKey) {
                    'leader' => EventRole::Leader->value,
                    'view' => EventRole::View->value,
                    default => EventRole::Edit->value,
                };
            }
            DB::table('event_admins')->insert([
                'id' => (string) Str::uuid(), 'event_id' => $id, 'admin_id' => $this->users[$adminKey],
                'permission' => $permission, 'created_at' => $this->now, 'updated_at' => $this->now,
            ]);
        }
    }

    private function category(string $eventKey, int $distance, float $price, ?int $quota): void
    {
        $event = $this->events[$eventKey];
        $id = (string) Str::uuid();
        DB::table('categories')->insert([
            'id' => $id, 'event_id' => $event['id'], 'category_type_id' => $this->categoryTypes[$distance],
            'price' => $price, 'quota' => $quota, 'max_participant' => $quota,
            'created_at' => $this->now, 'updated_at' => $this->now,
        ]);
        $this->categories[$eventKey][$distance] = ['id' => $id, 'price' => $price];

        if ($event['gear']) {
            foreach (['Nomor dada', 'Botol minum'] as $gear) {
                DB::table('mandatory_gears')->insert([
                    'id' => (string) Str::uuid(), 'event_id' => $event['id'], 'category_id' => $id,
                    'gear_name' => $gear, 'is_required' => true, 'created_at' => $this->now, 'updated_at' => $this->now,
                ]);
            }
        }
    }

    // ------------------------------------------------------------------
    // Builder: registrasi, transaksi, tiket, log
    // ------------------------------------------------------------------

    /**
     * @param  array{created?: Carbon, reserved?: Carbon, bib?: ?string, ticket?: bool, token?: string, checkedIn?: ?Carbon, amount?: float|int, proof?: bool, paymentStatus?: string}  $o
     */
    private function register(string $runnerKey, string $eventKey, int $distance, string $status, string $scenario, array $o = []): string
    {
        $runnerId = $this->runnerId($runnerKey);
        $this->note($this->events[$eventKey]['name'], $scenario, "qa.{$runnerKey}@example.com");

        return $this->insertRegistration($runnerId, $eventKey, $distance, $status, $o);
    }

    /**
     * @param  array<string, mixed>  $o
     */
    private function registerUser(string $email, string $eventKey, int $distance, string $status, string $scenario, array $o = []): string
    {
        $runnerId = (string) DB::table('users')->where('email', $email)->value('id');
        $this->note($this->events[$eventKey]['name'], $scenario, $email);

        return $this->insertRegistration($runnerId, $eventKey, $distance, $status, $o);
    }

    /**
     * @param  array<string, mixed>  $o
     */
    private function insertRegistration(string $runnerId, string $eventKey, int $distance, string $status, array $o): string
    {
        $event = $this->events[$eventKey];
        $category = $this->categories[$eventKey][$distance];

        return $this->insertRegistrationRows($runnerId, $event['id'], $category['id'], (float) ($o['amount'] ?? $category['price']), $status, $o + ['eventKey' => $eventKey, 'distance' => $distance]);
    }

    /**
     * @param  array<string, mixed>  $o
     */
    private function insertRegistrationRows(string $runnerId, string $eventId, string $categoryId, float $amount, string $status, array $o): string
    {
        $id = (string) Str::uuid();
        $createdAt = $o['created'] ?? $this->now->copy()->subDays(2);
        $isFinal = in_array($status, [RegistrationStatus::VERIFIED->value, RegistrationStatus::CANCELLED->value], true);
        $startDate = isset($o['eventKey']) ? $this->events[$o['eventKey']]['start'] : $createdAt->copy()->addDays(30);
        $reserved = $o['reserved'] ?? ($isFinal ? $startDate : $createdAt->copy()->addDay());
        $hasTicket = $isFinal && ($o['ticket'] ?? true);

        $bib = array_key_exists('bib', $o) ? $o['bib'] : ($hasTicket ? $this->nextBib($categoryId, $o) : null);

        DB::table('registrations')->insert([
            'id' => $id, 'runner_id' => $runnerId, 'event_id' => $eventId, 'category_id' => $categoryId,
            'bib_number' => $bib, 'status' => $status, 'slot_reserved_until' => $reserved,
            'created_at' => $createdAt, 'updated_at' => $createdAt,
        ]);
        $this->log($id, RegistrationAction::REGISTERED->value, $runnerId, 'Pendaftaran peserta.', $createdAt);

        $paymentStatus = $o['paymentStatus'] ?? match ($status) {
            RegistrationStatus::WAITING_PAYMENT->value, RegistrationStatus::WAITING_CONFIRMATION->value => PaymentStatus::PENDING->value,
            RegistrationStatus::REJECTED->value => PaymentStatus::REJECTED->value,
            RegistrationStatus::EXPIRED->value => PaymentStatus::EXPIRED->value,
            default => PaymentStatus::APPROVED->value,
        };
        $hasProof = $o['proof'] ?? ($amount > 0 && ! in_array($status, [RegistrationStatus::WAITING_PAYMENT->value, RegistrationStatus::EXPIRED->value], true));
        $paidAt = $createdAt->copy()->addMinutes(30);
        $reviewedAt = $paidAt->copy()->addHours(2)->min($this->now);
        $reviewed = in_array($paymentStatus, [PaymentStatus::APPROVED->value, PaymentStatus::REJECTED->value], true);

        DB::table('transactions')->insert([
            'id' => (string) Str::uuid(), 'registration_id' => $id, 'refund_request_id' => null,
            'transaction_type' => TransactionType::REGISTRATION->value, 'direction' => TransactionDirection::IN->value,
            'amount' => $amount, 'payment_method' => $hasProof ? $this->method($id) : null, 'payment_status' => $paymentStatus,
            'expired' => $createdAt->copy()->addDay(), 'proof_path' => $hasProof ? $this->paymentProof($id) : null,
            'verified_by' => $reviewed ? $this->users['leader'] : null, 'verified_at' => $reviewed ? $reviewedAt : null,
            'notes' => match ($paymentStatus) {
                PaymentStatus::REJECTED->value => 'Bukti pembayaran tidak sesuai nominal.',
                PaymentStatus::EXPIRED->value => 'Batas waktu pembayaran terlewati.',
                default => null,
            },
            'created_at' => $createdAt, 'updated_at' => $reviewed ? $reviewedAt : $createdAt,
        ]);

        if ($hasProof) {
            $this->log($id, RegistrationAction::PAYMENT_SUBMITTED->value, $runnerId, 'Bukti pembayaran dikirim.', $paidAt);
        }
        if ($status === RegistrationStatus::EXPIRED->value) {
            $this->log($id, RegistrationAction::REGISTRATION_EXPIRED->value, $this->users['leader'], 'Pendaftaran kedaluwarsa.', $createdAt->copy()->addDay());
        } elseif ($status === RegistrationStatus::REJECTED->value) {
            $this->log($id, RegistrationAction::PAYMENT_REJECTED->value, $this->users['leader'], 'Pembayaran ditolak.', $reviewedAt);
        } elseif ($isFinal) {
            $this->log($id, RegistrationAction::PAYMENT_VERIFIED->value, $this->users['leader'], 'Pembayaran diverifikasi.', $reviewedAt);
        }

        if ($hasTicket) {
            $checkedIn = $o['checkedIn'] ?? null;
            $this->buffer['tickets'][] = [
                'id' => (string) Str::uuid(), 'registration_id' => $id,
                'token' => 'TKT-QA-'.($o['token'] ?? strtoupper(Str::random(12))),
                'checked_in' => $checkedIn, 'checked_by' => $checkedIn ? $this->users['leader'] : null,
                'created_at' => $reviewedAt, 'updated_at' => $checkedIn ?? $reviewedAt,
            ];
            $this->log($id, RegistrationAction::TICKET_ISSUED->value, $this->users['leader'], 'Tiket diterbitkan.', $reviewedAt);
            if ($checkedIn) {
                $this->log($id, RegistrationAction::CHECKED_IN->value, $this->users['leader'], 'Peserta check-in.', $checkedIn);
            }
        }

        return $id;
    }

    /**
     * @param  array{type?: string, paid?: bool}  $o
     */
    private function changeRequest(string $registrationId, string $runnerKey, string $eventKey, int $fromKm, int $toKm, string $status, array $o = []): void
    {
        $from = $this->categories[$eventKey][$fromKm];
        $to = $this->categories[$eventKey][$toKm];
        $runnerId = $this->users[$runnerKey];
        $isUpgrade = $to['price'] > $from['price'];
        $difference = (float) $to['price'] - (float) $from['price'];
        $requestedAt = $this->now->copy()->subDays(4);
        $reviewedAt = $status === CategoryChangeStatus::PENDING->value ? null : $requestedAt->copy()->addHours(6);
        $changeId = (string) Str::uuid();

        DB::table('category_change_requests')->insert([
            'id' => $changeId, 'registration_id' => $registrationId,
            'type' => $isUpgrade ? CategoryChangeType::UPGRADE->value : CategoryChangeType::DOWNGRADE->value,
            'from_category_id' => $from['id'], 'to_category_id' => $to['id'], 'status' => $status,
            'price_difference' => $difference,
            'target_slot_reserved_until' => $status === CategoryChangeStatus::PENDING->value ? $this->now->copy()->addDays(2) : null,
            'reviewed_by' => $reviewedAt ? $this->users['leader'] : null,
            'reason' => $isUpgrade ? 'Ingin mencoba jarak yang lebih jauh.' : 'Kondisi fisik kurang prima, ingin jarak lebih pendek.',
            'reviewed_at' => $reviewedAt, 'created_at' => $requestedAt, 'updated_at' => $reviewedAt ?? $requestedAt,
        ]);
        $this->log($registrationId, RegistrationAction::CATEGORY_CHANGE_REQUESTED->value, $runnerId, 'Permintaan pindah kategori.', $requestedAt, $from['id'], $to['id'], $changeId);

        if ($status === CategoryChangeStatus::REJECTED->value) {
            $this->log($registrationId, RegistrationAction::CATEGORY_CHANGE_REJECTED->value, $this->users['leader'], 'Pindah kategori ditolak.', $reviewedAt, $from['id'], $to['id'], $changeId);

            return;
        }
        if ($status !== CategoryChangeStatus::APPROVED->value) {
            return;
        }

        $this->log($registrationId, RegistrationAction::CATEGORY_CHANGE_APPROVED->value, $this->users['leader'], 'Pindah kategori disetujui.', $reviewedAt, $from['id'], $to['id'], $changeId);
        $paid = $o['paid'] ?? true;

        if ($isUpgrade) {
            DB::table('transactions')->insert([
                'id' => (string) Str::uuid(), 'registration_id' => $registrationId, 'refund_request_id' => null,
                'category_change_request_id' => $changeId,
                'transaction_type' => TransactionType::CATEGORY_CHANGE->value, 'direction' => TransactionDirection::IN->value,
                'amount' => $difference, 'payment_method' => $paid ? PaymentMethod::QRIS->value : null,
                'payment_status' => $paid ? PaymentStatus::APPROVED->value : PaymentStatus::PENDING->value,
                'expired' => $this->now->copy()->subDays(3), 'proof_path' => $paid ? $this->paymentProof($changeId) : null,
                'verified_by' => $paid ? $this->users['leader'] : null, 'verified_at' => $paid ? $reviewedAt : null,
                'notes' => 'Selisih biaya pindah kategori.', 'created_at' => $reviewedAt, 'updated_at' => $reviewedAt,
            ]);

            return;
        }

        $refundAmount = abs($difference);
        $refundId = (string) Str::uuid();
        $refundedAt = $reviewedAt->copy()->addDay()->min($this->now);

        DB::table('refund_requests')->insert([
            'id' => $refundId, 'registration_id' => $registrationId,
            'category_change_request_id' => $changeId,
            'reason' => 'Pengembalian selisih harga downgrade kategori.',
            'refund_terms' => 'Pengembalian selisih harga kategori.', 'status' => RefundStatus::REFUNDED->value,
            'refund_percentage' => 0, 'refund_amount' => $refundAmount,
            'rejection_reason' => null, 'no_rekening' => '1234567890', 'provider' => 'BCA',
            'account_holder_name' => 'QA Runner', 'is_event_cancellation' => false,
            'requested_at' => $reviewedAt, 'reviewed_by' => $this->users['leader'],
            'reviewed_at' => $reviewedAt, 'refunded_at' => $refundedAt,
            'proof_path' => $this->paymentProof($changeId),
        ]);

        DB::table('transactions')->insert([
            'id' => (string) Str::uuid(), 'registration_id' => $registrationId, 'refund_request_id' => $refundId,
            'category_change_request_id' => $changeId,
            'transaction_type' => TransactionType::REFUND->value, 'direction' => TransactionDirection::OUT->value,
            'amount' => $refundAmount, 'payment_method' => PaymentMethod::TRANSFER_BANK->value,
            'payment_status' => PaymentStatus::APPROVED->value, 'expired' => null, 'proof_path' => $this->paymentProof($changeId),
            'verified_by' => $this->users['leader'], 'verified_at' => $refundedAt,
            'notes' => 'Pengembalian selisih downgrade (bukti transfer dicatat admin).', 'created_at' => $refundedAt, 'updated_at' => $refundedAt,
        ]);
    }

    private function refund(string $registrationId, string $runnerKey, string $eventKey, string $status): void
    {
        $event = $this->events[$eventKey];
        $runnerId = $this->users[$runnerKey];
        $registrationAmount = (float) DB::table('transactions')->where('registration_id', $registrationId)->value('amount');
        $percentage = (float) $event['refund'];
        $refundAmount = round($registrationAmount * $percentage / 100, 2);
        $requestedAt = $this->now->copy()->subDays(2);
        $reviewedAt = $status === RefundStatus::PENDING->value ? null : $requestedAt->copy()->addHours(8);
        $refundedAt = $status === RefundStatus::REFUNDED->value ? $reviewedAt->copy()->addDay()->min($this->now) : null;
        $rejected = $status === RefundStatus::REJECTED->value;
        $isEventCancellation = $eventKey === 'cancelled';
        $refundId = (string) Str::uuid();

        DB::table('refund_requests')->insert([
            'id' => $refundId, 'registration_id' => $registrationId,
            'category_change_request_id' => null,
            'reason' => $isEventCancellation ? 'Event dibatalkan oleh penyelenggara.' : 'Berhalangan hadir.',
            'refund_terms' => $isEventCancellation ? 'Event dibatalkan oleh penyelenggara: refund 100%.' : $event['refund_terms']->toIso8601String(), 'status' => $status,
            'refund_percentage' => $percentage, 'refund_amount' => $rejected ? 0 : $refundAmount,
            'rejection_reason' => $rejected ? 'Pengajuan melewati batas waktu refund.' : null,
            // Refund massal event batal dibuat sistem: belum ada data rekening peserta.
            'no_rekening' => $isEventCancellation ? null : '1234567890',
            'provider' => $isEventCancellation ? null : 'BCA',
            'account_holder_name' => $isEventCancellation ? null : 'QA Runner',
            'is_event_cancellation' => $isEventCancellation,
            'requested_at' => $requestedAt, 'reviewed_by' => $reviewedAt ? $this->users['leader'] : null,
            'reviewed_at' => $reviewedAt, 'refunded_at' => $refundedAt,
            'proof_path' => $refundedAt ? $this->paymentProof($refundId) : null,
        ]);
        $this->log($registrationId, RegistrationAction::REFUND_REQUESTED->value, $runnerId, 'Pengajuan refund.', $requestedAt);

        if ($rejected) {
            $this->log($registrationId, RegistrationAction::REFUND_REJECTED->value, $this->users['leader'], 'Refund ditolak.', $reviewedAt);
        } elseif ($reviewedAt) {
            $this->log($registrationId, RegistrationAction::REFUND_APPROVED->value, $this->users['leader'], 'Refund disetujui.', $reviewedAt);
        }
        if ($refundedAt) {
            $this->log($registrationId, RegistrationAction::REFUNDED->value, $this->users['leader'], 'Dana dikembalikan.', $refundedAt);
            DB::table('transactions')->insert([
                'id' => (string) Str::uuid(), 'registration_id' => $registrationId, 'refund_request_id' => $refundId,
                'transaction_type' => TransactionType::REFUND->value, 'direction' => TransactionDirection::OUT->value,
                'amount' => $refundAmount, 'payment_method' => PaymentMethod::TRANSFER_BANK->value,
                'payment_status' => PaymentStatus::APPROVED->value, 'expired' => null, 'proof_path' => $this->paymentProof($refundId),
                'verified_by' => $this->users['leader'], 'verified_at' => $refundedAt, 'notes' => 'Refund ditransfer.',
                'created_at' => $refundedAt, 'updated_at' => $refundedAt,
            ]);
        }
    }

    /**
     * Ranking: waktu sama mendapat peringkat sama (1, 2, 2, 4). Overall dihitung lintas kategori.
     *
     * @param  array<int, array{registration_id: string, km: int, status: string, seconds: ?int}>  $results
     */
    private function raceResults(array $results, Carbon $at): void
    {
        $finished = collect($results)
            ->where('status', RaceResultStatus::FINISHED->value)
            ->sortBy('seconds')
            ->values();

        $overall = [];
        $perCategory = [];
        foreach ($finished as $index => $row) {
            $previous = $finished[$index - 1] ?? null;
            $overall[$row['registration_id']] = $previous && $previous['seconds'] === $row['seconds']
                ? $overall[$previous['registration_id']]
                : $index + 1;

            $sameCategory = $finished->where('km', $row['km'])->values();
            $position = $sameCategory->search(fn (array $candidate): bool => $candidate['registration_id'] === $row['registration_id']);
            $before = $sameCategory[$position - 1] ?? null;
            $perCategory[$row['registration_id']] = $before && $before['seconds'] === $row['seconds']
                ? $perCategory[$before['registration_id']]
                : $position + 1;
        }

        foreach ($results as $row) {
            $this->buffer['race_results'][] = [
                'id' => (string) Str::uuid(), 'registration_id' => $row['registration_id'], 'status' => $row['status'],
                'finish_time_seconds' => $row['seconds'] !== null && $row['status'] !== RaceResultStatus::DNF->value ? $row['seconds'] : null,
                'overall_rank' => $overall[$row['registration_id']] ?? null,
                'category_rank' => $perCategory[$row['registration_id']] ?? null,
                'created_at' => $at, 'updated_at' => $at,
            ];
        }
    }

    // ------------------------------------------------------------------
    // Util
    // ------------------------------------------------------------------

    /**
     * @param  array<string, mixed>  $o
     */
    private function nextBib(string $categoryId, array $o): string
    {
        $this->bibCounters[$categoryId] = ($this->bibCounters[$categoryId] ?? 0) + 1;

        return $this->prefixForCategory($categoryId).'-'.str_pad((string) $this->bibCounters[$categoryId], 3, '0', STR_PAD_LEFT);
    }

    private function bibPrefix(string $eventKey, int $distance): string
    {
        return $this->prefixForCategory($this->categories[$eventKey][$distance]['id']);
    }

    private function prefixForCategory(string $categoryId): string
    {
        return $this->bibPrefixes[$categoryId] ??= app(BibNumberService::class)->prefix(
            Category::query()->with(['event:id,name', 'categoryType:id,distance_km'])->findOrFail($categoryId)
        );
    }

    private function method(string $seed): string
    {
        return crc32($seed) % 2 === 0 ? PaymentMethod::QRIS->value : PaymentMethod::TRANSFER_BANK->value;
    }

    private function paymentProof(string $seed): string
    {
        $n = crc32($seed) % 6 + 1;

        return $this->asset('images/payment-proofs/demo-payment-'.$n.'.svg', ['#16a34a', '#0d9488', '#2563eb', '#7c3aed', '#c2410c', '#be123c'][$n - 1], 'BUKTI BAYAR #'.$n);
    }

    private function log(string $registrationId, string $action, ?string $actor, string $notes, Carbon $at, ?string $from = null, ?string $to = null, ?string $related = null): void
    {
        $this->buffer['registration_logs'][] = [
            'id' => (string) Str::uuid(), 'registration_id' => $registrationId, 'action' => $action,
            'from_category_id' => $from, 'to_category_id' => $to, 'actor_by' => $actor,
            'related_request_id' => $related, 'notes' => $notes, 'created_at' => $at, 'updated_at' => $at,
        ];
    }

    private function note(string $event, string $scenario, string $account): void
    {
        $this->catalog[] = [$event, $scenario, $account];
    }

    private function flush(): void
    {
        foreach (['registration_logs', 'tickets', 'race_results'] as $table) {
            foreach (array_chunk($this->buffer[$table] ?? [], 200) as $chunk) {
                DB::table($table)->insert($chunk);
            }
        }
    }
}
