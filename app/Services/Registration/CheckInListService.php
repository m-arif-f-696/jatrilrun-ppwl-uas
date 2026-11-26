<?php

namespace App\Services\Registration;

use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class CheckInListService
{
    /**
     * Daftar tiket peserta terverifikasi pada sebuah event beserta status check-in-nya.
     *
     * @param  array<string, mixed>  $filters  status (checked_in|pending), search, page, per_page
     * @return array{tickets: LengthAwarePaginator, counts: array{total: int, checked_in: int, pending: int}}
     */
    public function list(string $eventId, array $filters = []): array
    {
        if (! Event::query()->whereKey($eventId)->exists()) {
            throw new HttpResponseException(response()->json([
                'message' => 'Event tidak ditemukan.',
            ], 404));
        }

        $query = $this->baseQuery($eventId, $filters['search'] ?? null, $filters['registration_id'] ?? null);
        $date = $filters['date'] ?? null;

        $counts = [
            'total' => (clone $query)->count(),
            'checked_in' => (clone $query)
                ->whereNotNull('tickets.checked_in')
                ->when($date, fn (Builder $builder) => $builder->whereDate('tickets.checked_in', $date))
                ->count(),
        ];
        $counts['pending'] = $counts['total'] - (clone $query)->whereNotNull('tickets.checked_in')->count();

        $tickets = (clone $query)
            ->with([
                'registration:id,runner_id,event_id,category_id,bib_number',
                'registration.runner:id,name',
                'registration.category:id,category_type_id',
                'registration.category.categoryType:id,name',
                'checkedByAdmin:id,name',
            ])
            ->when(($filters['status'] ?? null) === 'checked_in', fn (Builder $builder) => $builder->whereNotNull('tickets.checked_in'))
            ->when(($filters['status'] ?? null) === 'pending', fn (Builder $builder) => $builder->whereNull('tickets.checked_in'))
            ->when($date, fn (Builder $builder) => $builder->whereDate('tickets.checked_in', $date))
            // Yang sudah check-in tampil lebih dulu (terbaru di atas), sisanya menyusul.
            ->orderByRaw('CASE WHEN tickets.checked_in IS NULL THEN 1 ELSE 0 END')
            ->orderByDesc('tickets.checked_in')
            ->orderBy('tickets.created_at')
            ->orderBy('tickets.id')
            ->paginate(
                (int) ($filters['per_page'] ?? 10),
                ['tickets.*'],
                'page',
                (int) ($filters['page'] ?? 1)
            );

        return ['tickets' => $tickets, 'counts' => $counts];
    }

    /**
     * Tiket milik registrasi VERIFIED di event ini, opsional dicari lewat nama peserta atau nomor BIB.
     *
     * @return Builder<Ticket>
     */
    private function baseQuery(string $eventId, ?string $search, ?string $registrationIdPrefix = null): Builder
    {
        return Ticket::query()
            ->whereHas('registration', function (Builder $registrationQuery) use ($eventId, $search, $registrationIdPrefix): void {
                $registrationQuery
                    ->where('event_id', $eventId)
                    ->where('status', RegistrationStatus::VERIFIED->value)
                    ->when($registrationIdPrefix, fn (Builder $idQuery) => $idQuery->whereRaw(DB::getDriverName() === 'pgsql' ? 'registrations.id::text like ?' : 'registrations.id like ?', [strtolower($registrationIdPrefix).'%']))
                    ->when($search !== null && $search !== '', function (Builder $searchQuery) use ($search): void {
                        $searchQuery->where(function (Builder $nested) use ($search): void {
                            $nested->whereLike('bib_number', "%{$search}%")
                                ->orWhereHas('runner', fn (Builder $runnerQuery) => $runnerQuery
                                    ->whereLike('name', "%{$search}%"));
                        });
                    });
            });
    }
}
