<?php

namespace Database\Seeders;

use App\Enums\CategoryChangeStatus;
use App\Enums\CategoryChangeType;
use App\Enums\PaymentStatus;
use App\Enums\RaceResultStatus;
use App\Enums\RefundStatus;
use App\Enums\RegistrationAction;
use App\Enums\RegistrationStatus;
use App\Enums\TransactionDirection;
use App\Enums\TransactionType;
use Database\Seeders\Concerns\CreatesDemoAssets;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RegistrationSeeder extends Seeder
{
    use CreatesDemoAssets;

    public function run(): void
    {
        $now = now();
        $runnerId = $this->userId('runner@example.com');
        $adminId = $this->userId('admin@example.com');
        $eventId = (string) DB::table('events')->where('slug', 'jatrilrun-mountain-challenge')->value('id');
        $categoryId = (string) DB::table('categories')->where('event_id', $eventId)->where('price', 150000)->value('id');
        $targetCategoryId = (string) DB::table('categories')->where('event_id', $eventId)->where('price', 250000)->value('id');
        $registrationId = (string) Str::uuid();

        DB::table('registrations')->insert([
            'id' => $registrationId, 'runner_id' => $runnerId, 'event_id' => $eventId, 'category_id' => $categoryId,
            'bib_number' => 'JR-101', 'bib_last_number' => 101, 'status' => RegistrationStatus::VERIFIED->value,
            'slot_reserved_until' => now()->addDays(28), 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('transactions')->insert([
            'id' => (string) Str::uuid(), 'registration_id' => $registrationId,
            'transaction_type' => TransactionType::REGISTRATION->value, 'direction' => TransactionDirection::IN->value,
            'amount' => 150000, 'payment_method' => 'transfer_bank', 'payment_status' => PaymentStatus::APPROVED->value,
            'expired' => now()->subDays(1), 'proof_path' => $this->asset('images/payment-proofs/demo-payment.svg', '#16a34a', 'PAID'),
            'verified_by' => $adminId, 'verified_at' => $now, 'notes' => 'Seed payment approved.',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $changeId = (string) Str::uuid();
        DB::table('category_change_requests')->insert([
            'id' => $changeId, 'registration_id' => $registrationId, 'type' => CategoryChangeType::UPGRADE->value,
            'from_category_id' => $categoryId, 'to_category_id' => $targetCategoryId, 'status' => CategoryChangeStatus::PENDING->value,
            'price_difference' => 100000, 'target_slot_reserved_until' => now()->addDays(2),
            'reason' => 'Ingin mencoba jarak yang lebih jauh.', 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('refund_requests')->insert([
            'id' => (string) Str::uuid(), 'registration_id' => $registrationId,
            'reason' => 'Contoh pengajuan refund untuk data demo.', 'status' => RefundStatus::APPROVED->value,
            'refund_percentage' => 75, 'refund_amount' => 112500, 'no_rekening' => '1234567890',
            'provider' => 'Bank Demo', 'requested_at' => $now, 'reviewed_by' => $adminId, 'reviewed_at' => $now,
        ]);
        $logs = [
            [RegistrationAction::REGISTERED->value, null, $categoryId, $runnerId, null, 'Seed registration.'],
            [RegistrationAction::PAYMENT_VERIFIED->value, null, null, $adminId, null, 'Seed payment verified.'],
            [RegistrationAction::CATEGORY_CHANGE_REQUESTED->value, $categoryId, $targetCategoryId, $runnerId, $changeId, 'Seed category change request.'],
        ];
        foreach ($logs as [$action, $from, $to, $actor, $related, $notes]) {
            DB::table('registration_logs')->insert([
                'id' => (string) Str::uuid(), 'registration_id' => $registrationId, 'action' => $action,
                'from_category_id' => $from, 'to_category_id' => $to, 'actor_by' => $actor,
                'related_request_id' => $related, 'notes' => $notes, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        DB::table('tickets')->insert([
            'id' => (string) Str::uuid(), 'registration_id' => $registrationId,
            'token' => 'seed-ticket-'.$registrationId, 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('race_results')->insert([
            'id' => (string) Str::uuid(), 'registration_id' => $registrationId,
            'status' => RaceResultStatus::FINISHED->value, 'finish_time' => '02:15:30',
            'overall_rank' => 1, 'category_rank' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    private function userId(string $email): string
    {
        return (string) DB::table('users')->where('email', $email)->value('id');
    }
}
