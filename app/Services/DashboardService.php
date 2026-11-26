<?php

namespace App\Services;

use App\Enums\RegistrationStatus;
use App\Models\EventAdmin;
use App\Models\Registration;

class DashboardService
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    public function getAdminStatistics(string $userId): array
    {
        // Menggunakan subquery langsung di mana EventAdmin terhubung ke Registrations
        $eventIds = EventAdmin::where('admin_id', $userId)->select('event_id');

        $baseQuery = Registration::whereIn('event_id', $eventIds);

        return [
            'total_registrations' => (clone $baseQuery)->count(),

            'waiting_registrations' => (clone $baseQuery)
                ->where('status', RegistrationStatus::WAITING_CONFIRMATION)
                ->count(),

            'checked_in_registrations' => (clone $baseQuery)
                ->whereHas('ticket', fn ($q) => $q->whereNotNull('checked_in'))
                ->count(),
        ];
    }

    public function getSuperAdminStatistics(): array
    {
        // Cukup 2 query efisien ke database

        // Query 1: Hitung Total & Waiting sekaligus pakai Conditional Aggregation
        $stats = Registration::query()
            ->selectRaw('
                COUNT(*) as total_registrations,
                COUNT(CASE WHEN status = ? THEN 1 END) as waiting_registrations
            ', [RegistrationStatus::WAITING_CONFIRMATION->value])
            ->first();

        // Query 2: Hitung yang checked-in
        $checkedInRegistrationsCount = Registration::query()
            ->whereHas('ticket', fn ($q) => $q->whereNotNull('checked_in'))
            ->count();

        return [
            'total_registrations' => (int) ($stats->total_registrations ?? 0),
            'waiting_registrations' => (int) ($stats->waiting_registrations ?? 0),
            'checked_in_registrations' => $checkedInRegistrationsCount,
        ];
    }

    public function getRunnerStatistics(string $userId): array
    {
        $stats = Registration::where('runner_id', $userId)
            ->selectRaw('
                COUNT(*) as total_events,
                COUNT(CASE WHEN status = ? THEN 1 END) as verified_registrations,
                COUNT(CASE WHEN status = ? THEN 1 END) as need_action
            ', [
                RegistrationStatus::VERIFIED->value,
                RegistrationStatus::WAITING_PAYMENT->value,
            ])
            ->first();

        return [
            'total_events' => (int) ($stats->total_events ?? 0),
            'verified_registrations' => (int) ($stats->verified_registrations ?? 0),
            'need_action' => (int) ($stats->need_action ?? 0),
        ];
    }
}
